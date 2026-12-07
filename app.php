
<?php
session_start();

$name = $_SESSION['tb_user_name'] ?? '';
$loggedIn = !empty($_SESSION['tb_user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tam-Bayan ng QCU</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --purple: #8064a2;
    --deep: #4e3868;
    --pale: #f4effa;
    --pink: #f9edf5;
    --border: #e8dcf4;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    background: #fcfaff;
    color: var(--deep);
    height: 100vh;
    overflow: hidden;
}

/* TOP BAR */
.topbar {
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 28px;
    background: #fff;
    border-bottom: 1px solid var(--border);
    position: relative;
    z-index: 3;
}

.brand {
    font: 700 1.3rem 'Playfair Display', serif;
    color: var(--deep);
    text-decoration: none;
    white-space: nowrap;
}

.brand span {
    color: var(--purple);
}

/* ACCOUNT */
.account {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: .9rem;
}

.account a {
    display: inline-block;
    padding: 9px 15px;
    border-radius: 22px;
    text-decoration: none;
    font-weight: 700;
}

.login {
    color: var(--deep);
    border: 1px solid var(--border);
}

.register {
    background: var(--deep);
    color: white;
}

.logout {
    background: var(--pink);
    color: var(--deep);
}

/* MAIN MENU - TOP NAVIGATION */
.main-nav {
    min-height: 62px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 28px;
    background: #fff;
    border-bottom: 1px solid var(--border);
    overflow-x: auto;
    overflow-y: hidden;
    white-space: nowrap;
    scrollbar-width: thin;
}

.nav-label {
    font-size: .68rem;
    letter-spacing: 1.5px;
    color: #a292b1;
    font-weight: 700;
    padding: 0 14px 0 0;
    flex-shrink: 0;
}

.nav-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 11px 17px;
    color: #665779;
    text-decoration: none;
    border-radius: 12px;
    font-size: .9rem;
    font-weight: 600;
    transition: .2s;
    flex-shrink: 0;
}

.nav-link:hover,
.nav-link.active {
    background: var(--pale);
    color: var(--deep);
}

.nav-link .ico {
    width: 22px;
    text-align: center;
    font-size: 1.05rem;
}

/* PAGE CONTENT */
.content {
    width: 100%;
    height: calc(100vh - 132px);
    background: #fcfaff;
}

.content iframe {
    border: 0;
    width: 100%;
    height: 100%;
    display: block;
    background: #fcfaff;
}

/* MOBILE */
@media(max-width:700px) {
    .topbar {
        height: 62px;
        padding: 0 14px;
    }

    .brand {
        font-size: 1.05rem;
    }

    .main-nav {
        min-height: 56px;
        padding: 0 12px;
        gap: 5px;
    }

    .nav-label {
        display: none;
    }

    .nav-link {
        padding: 10px 13px;
        font-size: .82rem;
        gap: 6px;
    }

    .nav-link .ico {
        font-size: 1rem;
    }

    .content {
        height: calc(100vh - 118px);
    }

    .account {
        gap: 6px;
    }

    .account a {
        padding: 8px 10px;
        font-size: .75rem;
    }

    .account .welcome {
        display: none;
    }
}

@media(max-width:400px) {
    .brand {
        font-size: .95rem;
    }

    .account a {
        padding: 7px 9px;
        font-size: .7rem;
    }
}
</style>
</head>

<body>

<!-- TOP BAR -->
<header class="topbar">

    <a class="brand" href="index.php" target="contentFrame">
        Tam-Bayan <span>ng QCU</span>
    </a>

    <div class="account">

        <span class="welcome" id="welcomeText">
            <?= $loggedIn
                ? 'Hi, ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '!'
                : 'Welcome, QCU student!' ?>
        </span>

        <span id="guestLinks" style="<?= $loggedIn ? 'display:none' : '' ?>">
            <a class="login" href="login.php" target="contentFrame">
                Log in
            </a>

            <a class="register" href="register.php" target="contentFrame">
                Sign up
            </a>
        </span>

        <span id="userLinks" style="<?= $loggedIn ? '' : 'display:none' ?>">
            <a class="logout" href="logout.php" target="_top">
                Log out
            </a>
        </span>

    </div>

</header>

<!-- MAIN MENU - TOP -->
<nav class="main-nav">


    <a class="nav-link active"
       href="index.php"
       target="contentFrame">

        <span class="ico"></span>
        <span class="txt">Home</span>

    </a>

    <a class="nav-link"
       href="store.php"
       target="contentFrame">

        <span class="ico"></span>
        <span class="txt">Our Shop</span>

    </a>

    <a class="nav-link"
       href="tambayan.php"
       target="contentFrame">

        <span class="ico"></span>
        <span class="txt">Tambayan</span>

    </a>

    <a class="nav-link"
       href="store_cart.php"
       target="contentFrame">

        <span class="ico"></span>
        <span class="txt">My Cart</span>

    </a>

    <a class="nav-link"
       href="login.php"
       target="contentFrame"
       id="navLogin"
       style="<?= $loggedIn ? 'display:none' : '' ?>">

        <span class="ico"></span>
        <span class="txt">Login / Register</span>

    </a>

</nav>

<!-- PAGE CONTENT -->
<main class="content">

    <iframe
        name="contentFrame"
        id="contentFrame"
        src="index.php"
        title="Tam-Bayan content">
    </iframe>

</main>

<script>
const frame = document.getElementById('contentFrame');

/* HIDE DUPLICATE NAVBAR AND UPDATE ACCOUNT */
frame.addEventListener('load', () => {

    try {
        const doc = frame.contentDocument;

        if (doc && doc.head &&
            !doc.getElementById('app-frame-style')) {

            const style = doc.createElement('style');

            style.id = 'app-frame-style';

            style.textContent = `
                .navbar {
                    display: none !important;
                }

                html {
                    scroll-padding-top: 18px !important;
                }
            `;

            doc.head.appendChild(style);
        }

    } catch (error) {
        console.log('Frame styling unavailable:', error);
    }

    updateAccount();

});

/* UPDATE LOGIN STATUS */
function updateAccount() {

    fetch('account_status.php', {
        cache: 'no-store'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Account status request failed');
        }

        return response.json();
    })
    .then(data => {

        document.getElementById('welcomeText').textContent =
            data.logged_in
                ? 'Hi, ' + data.name + '!'
                : 'Welcome, QCU student!';

        document.getElementById('guestLinks').style.display =
            data.logged_in ? 'none' : 'inline';

        document.getElementById('userLinks').style.display =
            data.logged_in ? 'inline' : 'none';

        document.getElementById('navLogin').style.display =
            data.logged_in ? 'none' : 'inline-flex';

    })
    .catch(error => {
        console.log('Account update error:', error);
    });

}

/* TOP MENU ACTIVE STATE */
document.querySelectorAll('.nav-link').forEach(link => {

    link.addEventListener('click', () => {

        document.querySelectorAll('.nav-link').forEach(item => {
            item.classList.remove('active');
        });

        link.classList.add('active');

    });

});
</script>

</body>
</html>
