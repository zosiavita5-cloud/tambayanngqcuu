
<?php

require_once 'db.php';
require_once 'auth.php';

/* REDIRECT IF ALREADY LOGGED IN */
if (tb_is_logged_in()) {
    header('Location: index.php');
    exit;
}

/* INITIALIZE MESSAGES */
$error = '';
$flash = $_SESSION['tb_flash'] ?? '';

unset($_SESSION['tb_flash']);

/* LOGIN PROCESS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    /* VALIDATE INPUT */
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {

        $error = 'Enter a valid email and password.';

    } else {

        /* FIND USER ACCOUNT */
        $stmt = $conn->prepare(
            'SELECT id, full_name, password_hash
             FROM tb_users
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->bind_param('s', $email);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        /* VERIFY PASSWORD */
        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['tb_user_id'] = (int) $user['id'];
            $_SESSION['tb_user_name'] = $user['full_name'];

            /* REDIRECT AFTER LOGIN */
            $dest = $_SESSION['tb_after_login'] ?? 'index.php';

            unset($_SESSION['tb_after_login']);

            header(
                'Location: ' .
                ($dest === 'store_cart.php' ? 'store_cart.php' : 'index.php')
            );

            exit;

        } else {

            $error = 'Incorrect email or password.';

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Log in | Tam-Bayan ng QCU</title>

    <link rel="stylesheet" href="style.css">

    <style>

        /* LOGIN CONTAINER */
        .auth-wrap {
            max-width: 480px;
            margin: 55px auto;
            padding: 0 20px;
        }

        /* LOGIN CARD */
        .auth-card {
            background: #fff;
            border: 1px solid #eee5f6;
            border-radius: 22px;
            padding: 30px;
            box-shadow: 0 12px 35px rgba(82, 54, 110, .08);
        }

        .auth-card h1 {
            font-size: 2.3rem;
            margin: 8px 0;
        }

        /* FORM LABELS */
        .auth-card label {
            display: block;
            font-weight: 600;
            margin: 15px 0 6px;
        }

        /* FORM INPUTS */
        .auth-card input {
            width: 100%;
            padding: 13px;
            border: 1px solid #e8dcf4;
            border-radius: 11px;
            font: inherit;
        }

        /* LOGIN BUTTON */
        .auth-card button {
            width: 100%;
            margin-top: 20px;
        }

        /* NOTIFICATIONS */
        .auth-msg {
            padding: 12px;
            border-radius: 10px;
            background: #f4effa;
            color: #4e3868;
            margin: 12px 0;
        }

        .auth-error {
            background: #fff0f0;
            color: #963b55;
        }

    </style>

</head>

<body>

    <!-- LOGIN SECTION -->
    <main class="auth-wrap">

        <div class="auth-card">

            <!-- HEADER -->
            <span class="eyebrow">WELCOME BACK</span>

            <h1>Log in</h1>

            <p>
                Sign in to place your order and enjoy your QCU break.
            </p>

            <!-- FLASH MESSAGE -->
            <?php if ($flash): ?>

                <div class="auth-msg">
                    <?= tb_e($flash) ?>
                </div>

            <?php endif; ?>

            <!-- ERROR MESSAGE -->
            <?php if ($error): ?>

                <div class="auth-msg auth-error">
                    <?= tb_e($error) ?>
                </div>

            <?php endif; ?>

            <!-- LOGIN FORM -->
            <form method="post">

                <label for="email">
                    Email address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    autocomplete="email"
                >

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >

                <button
                    class="btn btn-primary"
                    type="submit"
                >
                    Log in
                </button>

            </form>

            <!-- REGISTER LINK -->
            <p style="margin-top: 18px;">
                Don't have an account?
                <a href="register.php">Create one here</a>.
            </p>

        </div>

    </main>

</body>

</html>
