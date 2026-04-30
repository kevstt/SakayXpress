<?php
// ══════════════════════════════════════════════
//  SakayXpress – Database Helper
// ══════════════════════════════════════════════

class DB {
    private static $instance = null;
    private $pdo;
    private $table_name;
    private $wheres = [];
    private $orderBy;
    private $limit;

    private function __construct() {
        $dsn = DB_DRIVER . ':host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $this->pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public static function getInstance() {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }

    public function table($name) {
        $clone = clone $this;
        $clone->table_name = DB_PREFIX . $name;
        $clone->wheres  = [];
        $clone->orderBy = null;
        $clone->limit   = null;
        return $clone;
    }

    public function where($col, $val) {
        $this->wheres[] = [$col, $val];
        return $this;
    }

    public function order($col, $dir = 'ASC') {
        $this->orderBy = "$col $dir";
        return $this;
    }

    public function limit($n) {
        $this->limit = (int)$n;
        return $this;
    }

    private function buildWhere() {
        if (empty($this->wheres)) return ['', []];
        $parts  = array_map(fn($w) => "`{$w[0]}` = ?", $this->wheres);
        $values = array_column($this->wheres, 1);
        return [' WHERE ' . implode(' AND ', $parts), $values];
    }

    public function get() {
        [$where, $vals] = $this->buildWhere();
        $sql = "SELECT * FROM `{$this->table_name}`{$where} LIMIT 1";
        $st  = $this->pdo->prepare($sql);
        $st->execute($vals);
        return $st->fetch() ?: null;
    }

    public function get_all() {
        [$where, $vals] = $this->buildWhere();
        $sql = "SELECT * FROM `{$this->table_name}`{$where}";
        if ($this->orderBy) $sql .= " ORDER BY {$this->orderBy}";
        if ($this->limit)   $sql .= " LIMIT {$this->limit}";
        $st = $this->pdo->prepare($sql);
        $st->execute($vals);
        return $st->fetchAll() ?: [];
    }

    public function count() {
        [$where, $vals] = $this->buildWhere();
        $sql = "SELECT COUNT(*) FROM `{$this->table_name}`{$where}";
        $st  = $this->pdo->prepare($sql);
        $st->execute($vals);
        return (int)$st->fetchColumn();
    }

    public function insert($data) {
        $cols = implode('`,`', array_keys($data));
        $phs  = implode(',', array_fill(0, count($data), '?'));
        $sql  = "INSERT INTO `{$this->table_name}` (`{$cols}`) VALUES ({$phs})";
        $st   = $this->pdo->prepare($sql);
        $st->execute(array_values($data));
        return $this->pdo->lastInsertId();
    }

    public function update($data) {
        [$where, $wvals] = $this->buildWhere();
        $sets = implode(',', array_map(fn($k) => "`{$k}` = ?", array_keys($data)));
        $sql  = "UPDATE `{$this->table_name}` SET {$sets}{$where}";
        $st   = $this->pdo->prepare($sql);
        $st->execute([...array_values($data), ...$wvals]);
        return $st->rowCount();
    }

    public function delete() {
        [$where, $vals] = $this->buildWhere();
        $sql = "DELETE FROM `{$this->table_name}`{$where}";
        $st  = $this->pdo->prepare($sql);
        $st->execute($vals);
        return $st->rowCount();
    }

    public function raw($sql, $vals = []) {
        $st = $this->pdo->prepare($sql);
        $st->execute($vals);
        return $st->fetchAll();
    }

    public function rawOne($sql, $vals = []) {
        $st = $this->pdo->prepare($sql);
        $st->execute($vals);
        return $st->fetch() ?: null;
    }
}

function db() { return DB::getInstance(); }
