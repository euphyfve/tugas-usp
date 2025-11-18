<?php
$currentPageName = basename($_SERVER['PHP_SELF']);
?>
<style>
    .bg-black {
        background-color: #000;
    }

    #logo {
        width: 30px;
        height: 30px;
        border-radius: 4px;
    }

    .navbar-brand {
        padding: 14px 20px;
        font-size: 16px;
    }

    .navbar-nav {
        width: 100%;
    }

    .nav-item {
        padding: 6px 14px;
        text-align: center;
    }

    .nav-link {
        padding-bottom: 10px;
    }

    .v-line {
        background-color: gray;
        width: 1px;
        height: 20px;
    }

    .navbar-collapse.collapse.in {
        display: block !important;
    }

    @media (max-width: 576px) {
        .nav-item {
            width: 100%;
            text-align: left;
        }

        .v-line {
            display: none;
        }
    }
</style>

<nav class="navbar navbar-expand-sm navbar-dark bg-black py-0 px-0">
    <a class="navbar-brand" href="#"><img id="logo" src="https://i.imgur.com/K7Nwq4V.jpg"> &nbsp;&nbsp;&nbsp;Alpin E-Ticketing</a>
    <span class="v-line"></span>
    <button class="navbar-toggler mr-3" type="button" data-toggle="collapse" data-target="#navbarNav"
        aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav">
            <li class="nav-item <?php echo $currentPageName === 'dashboard.php' ? 'active' : ''; ?>">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
            </li>
            <li class="nav-item <?php echo $currentPageName === 'tickets.php' ? 'active' : ''; ?>">
                <a class="nav-link" href="tickets.php">Tickets</a>
            </li>
            <li class="nav-item <?php echo $currentPageName === 'transactions.php' ? 'active' : ''; ?>">
                <a class="nav-link" href="transactions.php">Transactions</a>
            </li>
            <li class="nav-item <?php echo $currentPageName === 'orders.php' ? 'active' : ''; ?>">
                <a class="nav-link" href="orders.php">Orders</a>
            </li>
        </ul>
        <div class="ml-auto pr-3 py-2">
            <a href="../logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.0.3/css/font-awesome.css">