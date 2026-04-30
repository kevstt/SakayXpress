<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Record - Dark Mode</title>
    <link rel="stylesheet" href="/css/style.css"> 
    <style>
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(-45deg, #0f0c29, #302b63, #24243e, #1e1e3f);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            color: #e0e0e0;
        }

        .form-container {
            background: rgba(20, 20, 35, 0.85);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            width: 100%;
            max-width: 420px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            position: relative;
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            color: #bb86fc;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: bold;
            transition: 0.3s;
        }

        .back-btn:hover { color: #fff; }

        h2 {
            text-align: center;
            color: #bb86fc;
            margin-bottom: 30px;
            font-weight: 300;
            letter-spacing: 1px;
        }

        .form-group { margin-bottom: 20px; }

        label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: #a0a0c0;
            font-size: 0.85rem;
            text-transform: uppercase;
        }

        input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            box-sizing: border-box;
            color: #fff;
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: #7f5af0;
            box-shadow: 0 0 15px rgba(127, 90, 240, 0.2);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-pass {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #a0a0c0;
            font-size: 1.1rem;
            user-select: none;
        }

        .toggle-pass:hover { color: #fff; }

        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(45deg, #6200ee, #03dab6);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 15px;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }

        button:hover {
            filter: brightness(1.3);
            transform: translateY(-2px);
            box-shadow: 0 0 20px rgba(3, 218, 182, 0.5);
        }

        button:focus {
            outline: none;
            filter: brightness(1.3);
            box-shadow: 0 0 20px rgba(3, 218, 182, 0.5);
        }

        ::placeholder { color: #666; opacity: 1; }
    </style>
</head>
<body>

    <?php
     if($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'password' => trim($_POST['password'] ?? ''),
            'email'    => trim($_POST['email'] ?? ''),
            'Sex'      => trim($_POST['sex'] ?? ''),
            'status'   => trim($_POST['status'] ?? ''),
            'age'      => trim($_POST['age'] ?? ''),
        ];

        $res = db()->table('users')->insert($data);
        if($res) {
            header('Location: ' . url('/show'));
            exit;
        }
     }
    ?>

    <div class="form-container">
        <a href="<?= url('/show') ?>" class="back-btn">← BACK</a>
        <h2>Add Record</h2>
        <form id="addForm" action="<?= url('/add') ?>" method="post" autocomplete="off">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Username" autocomplete="new-password" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="new-password" required>
                    <span class="toggle-pass" onclick="togglePass('password', this)">👁</span>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="email@example.com" required>
            </div>

            <div style="display: flex; gap: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="sex">Sex</label>
                    <input type="text" id="sex" name="sex" placeholder="M/F">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="age">Age</label>
                    <input type="number" id="age" name="age" placeholder="0">
                </div>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <input type="text" id="status" name="status" placeholder="Single/Married">
            </div>

            <button type="button" onclick="validateAndConfirm()">Save Record</button>
        </form>
    </div>

    <script>
        function togglePass(fieldId, icon) {
            const input = document.getElementById(fieldId);
            if (input.type === 'password') {
                input.type = 'text';
              
            } else {
                input.type = 'password';
                icon.textContent = '👁';
            }
        }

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

        function validateAndConfirm() {
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            const sex = document.getElementById('sex').value.trim();
            const age = document.getElementById('age').value.trim();
            const status = document.getElementById('status').value.trim();

            if (!username || !email || !password || !sex || !age || !status) {
                Swal.fire({
                    title: 'Empty Fields!',
                    text: 'Please fill out all fields before saving.',
                    icon: 'error',
                    background: '#141423',
                    color: '#fff',
                    confirmButtonColor: '#ef4444'
                });
                return;
            }

            Swal.fire({
                title: 'Are you sure?',
                text: "Do you want to add this new record?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#03dab6',
                cancelButtonColor: '#6200ee',
                confirmButtonText: 'Yes, save it!',
                background: '#141423',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('addForm').submit();
                }
            });
        }
    </script>
</body>
</html>