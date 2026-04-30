<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Records | Dashboard</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: linear-gradient(-45deg, #0f0c29, #302b63, #24243e, #1e1e3f);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            margin: 0;
            padding: 50px 20px;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .page-header { text-align: center; margin-bottom: 40px; }
        .page-header h1 {
            font-size: 1.8rem; font-weight: 300; letter-spacing: 4px;
            text-transform: uppercase; color: rgba(255, 255, 255, 0.9);
            margin: 0; border-bottom: 2px solid #7f5af0;
            display: inline-block; padding-bottom: 10px;
        }

        .container {
            width: 100%; max-width: 1050px;
            background: rgba(30, 30, 50, 0.6);
            border-radius: 16px; backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
        }

        .toolbar {
            padding: 25px 30px; display: flex;
            justify-content: space-between; align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .toolbar h2 { font-size: 1.2rem; font-weight: 500; margin: 0; color: #bb86fc; }

        .btn-add {
            background: #7f5af0; color: white; text-decoration: none;
            padding: 10px 24px; border-radius: 8px; font-size: 0.85rem;
            font-weight: 600; transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(127, 90, 240, 0.3);
        }

        .btn-add:hover { background: #9472f5; transform: translateY(-2px); }

        table { width: 100%; border-collapse: collapse; }
        th {
            background: rgba(255, 255, 255, 0.03); text-align: left;
            padding: 18px 30px; font-size: 0.75rem; text-transform: uppercase;
            color: #94a3b8; border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        td { padding: 18px 30px; font-size: 0.9rem; color: #cbd5e1; border-bottom: 1px solid rgba(255, 255, 255, 0.02); }
        .id-badge { color: #7f5af0; font-weight: bold; }

        .action-links a { text-decoration: none; font-size: 0.8rem; font-weight: 600; margin-right: 15px; }
        .edit { color: #2cb67d; }
        .delete { color: #ef4444; cursor: pointer; }

        .footer { margin-top: 30px; color: #475569; font-size: 0.75rem; text-transform: uppercase; }
    </style>
</head>
<body>

    <div class="page-header">
        <h1>All Records</h1>
        <p>Database Management System</p>
    </div>

    <div class="container">
        <div class="toolbar">
            <h2>User Management</h2>
            <a href="<?= url('/add') ?>" class="btn-add">NEW RECORD</a>
        </div>

        <?php $rows = db()->table('users')->get_all(); ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User Information</th>
                    <th>Email</th>
                    <th>Sex</th>
                    <th>Status</th>
                    <th>Age</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $row): ?>
                <tr>
                    <td class="id-badge">#<?= esc($row['id']) ?></td>
                    <td style="font-weight: 500; color: #fff;"><?= esc($row['username']) ?></td>
                    <td><?= esc($row['email']) ?></td>
                    <td><?= esc($row['Sex']) ?></td>
                    <td>
                        <span style="background: rgba(187, 134, 252, 0.1); padding: 4px 10px; border-radius: 20px; font-size: 0.8rem;">
                            <?= esc($row['status']) ?>
                        </span>
                    </td>
                    <td><?= esc($row['age']) ?></td>
                    <td class="action-links" style="text-align: right;">
                        <a href="<?= url('/update/' .$row['id'])?>" class="edit">EDIT</a>
                        <a href="javascript:void(0)" class="delete" onclick="confirmDelete('<?= url('/delete/' .$row['id']) ?>')">DELETE</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="footer">
        &copy; 2026 Kevs Admin Dashboard Portal
    </div>

    <script>
        // ============ MINIMAL SWAL REPLACEMENT (no CDN, no file needed) ============
        const Swal = {
            fire(opts) {
                return new Promise((resolve) => {
                    const overlay = document.createElement('div');
                    overlay.style.cssText = `
                        position:fixed;inset:0;background:rgba(0,0,0,0.7);
                        display:flex;align-items:center;justify-content:center;z-index:99999;
                    `;

                    const icons = {
                        error:    `<div style="font-size:3rem;color:#ef4444;">✕</div>`,
                        warning:  `<div style="font-size:3rem;color:#f59e0b;">⚠</div>`,
                        question: `<div style="font-size:3rem;color:#03dab6;">?</div>`,
                        info:     `<div style="font-size:3rem;color:#7f5af0;">ℹ</div>`,
                        success:  `<div style="font-size:3rem;color:#2cb67d;">✓</div>`,
                    };

                    const box = document.createElement('div');
                    box.style.cssText = `
                        background:${opts.background||'#141423'};color:${opts.color||'#fff'};
                        padding:40px 30px;border-radius:16px;max-width:380px;width:90%;
                        text-align:center;box-shadow:0 25px 50px rgba(0,0,0,0.5);
                        border:1px solid rgba(255,255,255,0.1);
                    `;

                    box.innerHTML = `
                        ${icons[opts.icon]||''}
                        <div style="font-size:1.3rem;font-weight:600;margin:15px 0 8px;">${opts.title||''}</div>
                        <div style="font-size:0.9rem;color:#a0a0c0;margin-bottom:25px;">${opts.text||''}</div>
                        <div style="display:flex;gap:10px;justify-content:center;">
                            ${opts.showCancelButton ? `<button id="swal-cancel" style="
                                padding:10px 24px;border:none;border-radius:8px;cursor:pointer;
                                font-weight:600;font-size:0.9rem;
                                background:${opts.cancelButtonColor||'#6200ee'};color:#fff;
                            ">Cancel</button>` : ''}
                            <button id="swal-confirm" style="
                                padding:10px 24px;border:none;border-radius:8px;cursor:pointer;
                                font-weight:600;font-size:0.9rem;
                                background:${opts.confirmButtonColor||'#03dab6'};color:#fff;
                            ">${opts.confirmButtonText||'OK'}</button>
                        </div>
                    `;

                    overlay.appendChild(box);
                    document.body.appendChild(overlay);

                    box.querySelector('#swal-confirm').onclick = () => {
                        document.body.removeChild(overlay);
                        resolve({ isConfirmed: true });
                    };

                    const cancelBtn = box.querySelector('#swal-cancel');
                    if (cancelBtn) {
                        cancelBtn.onclick = () => {
                            document.body.removeChild(overlay);
                            resolve({ isConfirmed: false });
                        };
                    }

                    overlay.onclick = (e) => {
                        if (e.target === overlay) {
                            document.body.removeChild(overlay);
                            resolve({ isConfirmed: false });
                        }
                    };
                });
            }
        };
        // ============ END SWAL REPLACEMENT ============

        function confirmDelete(deleteUrl) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#7f5af0',
                confirmButtonText: 'Yes, delete it!',
                background: '#1e1e3f',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = deleteUrl;
                }
            });
        }
    </script>
</body>
</html>