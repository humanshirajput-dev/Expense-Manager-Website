<?php
session_start();
require_once "db.php";

$hasSessionUser = isset($_SESSION["user_id"]) && (int) $_SESSION["user_id"] > 0;
$rows = [];
$totalExpense = 0.00;

if ($hasSessionUser) {
    $user_id = (int) $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "SELECT id, title, amount, category, expense_date, payment_mode, notes
         FROM expenses
         WHERE user_id = ?
         ORDER BY expense_date DESC, id DESC"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
        $totalExpense += (float) $row["amount"];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - Expense Manager</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media (min-width: 769px) {
            .navbar-top .nav-container #menuToggle {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .navbar-top .nav-container {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                flex-wrap: wrap !important;
            }

            .navbar-top .nav-container #menuToggle {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                cursor: pointer !important;
                background-color: #1e293b !important;
                color: #ffffff !important;
                border: 1px solid rgba(255, 255, 255, 0.25) !important;
                padding: 8px 12px !important;
                border-radius: 6px !important;
            }

            .navbar-top .nav-container ul#navlinks {
                display: none !important;
            }

            .navbar-top .nav-container ul#navlinks.active {
                display: flex !important;
                flex-direction: column !important;
                width: 100% !important;
                margin-top: 10px !important;
                padding: 8px !important;
                gap: 6px !important;
                background-color: #0d131f !important;
                border: 1px solid rgba(255, 255, 255, 0.12) !important;
                border-radius: 8px !important;
            }

            .navbar-top .nav-container ul#navlinks.active li {
                display: block !important;
                width: 100% !important;
                list-style: none !important;
            }

            .navbar-top .nav-container ul#navlinks.active li a {
                display: flex !important;
                align-items: center !important;
                gap: 10px !important;
                width: 100% !important;
                padding: 10px 14px !important;
                color: #e2e8f0 !important;
                text-decoration: none !important;
                border-radius: 6px !important;
            }

            .navbar-top .nav-container ul#navlinks.active li a:hover,
            .navbar-top .nav-container ul#navlinks.active li a.active {
                background-color: #1e293b !important;
                color: #ffffff !important;
            }
        }

        @media (max-width: 768px) {
            html, body {
                max-width: 100% !important;
                overflow-x: hidden !important;
            }

            .table-responsive,
            .table-container,
            .history-table-wrap {
                width: 100% !important;
                max-width: 100% !important;
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch;
            }

            .expense-table {
                display: table !important;
                width: 100% !important;
                min-width: 650px;
                border-collapse: collapse;
            }

            .expense-table th,
            .expense-table td {
                white-space: nowrap;
                padding: 10px 8px;
                font-size: 13px;
            }
        }

        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #1f2937;
        }
        .history-wrapper {
            max-width: 1050px;
            margin: 90px auto 30px auto;
            padding: 24px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }
        .history-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e5e7eb;
        }
        .history-top h2 {
            margin: 0;
            font-size: 22px;
            color: #111827;
        }
        .summary-box {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 15px;
        }
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        .expense-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }
        .expense-table thead {
            background-color: #1e293b;
            color: #ffffff;
        }
        .expense-table th,
        .expense-table td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }
        .expense-table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .expense-table tbody tr:hover {
            background-color: #f1f5f9;
        }
        .amount-cell {
            font-weight: bold;
            color: #0f172a;
        }
        .empty-state {
            text-align: center;
            padding: 36px 16px;
            color: #6b7280;
            font-size: 15px;
        }
    </style>
</head>
<body>
    <nav class="navbar-top">
        <div class="nav-container">
            <div class="logo-container">
                <img src="newlogo.jpeg" alt="Logo" class="logo-img">
            </div>
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>
            <ul class="nav-links" id="navlinks">
                <li><a href="index.html"><i class="fa-solid fa-house"></i> Home</a></li>
                <li><a href="about.html"><i class="fa-solid fa-chart-pie"></i> About</a></li>
                <li><a href="http://localhost/PROJECT/addexpense.php"><i class="fa-solid fa-circle-plus"></i> Add Expense</a></li>
                <li><a href="transactionhistory.php" class="active"><i class="fa-solid fa-right-left"></i> Transaction History</a></li>
                <li><a href="Reports.php"><i class="fa-solid fa-chart-line"></i> Reports</a></li>
                <li><a href="saving.html"><i class="fa-solid fa-piggy-bank"></i> Saving/Goals</a></li>
                <li>
                    <a href="profile.html" id="profile-nav-link">
                        <i class="fa-solid fa-user-gear"></i> <span id="nav-user-name">Profile</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="history-wrapper">
        <div class="history-top">
            <h2>Transaction History</h2>
            <div class="summary-box">
                Total Expense: ₹<?php echo number_format($totalExpense, 2); ?>
            </div>
        </div>

        <?php if (!$hasSessionUser): ?>
            <div class="empty-state" id="session-sync-msg">
                Syncing your profile session...
            </div>
        <?php elseif (count($rows) > 0): ?>
            <div class="table-responsive">
                <table class="expense-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Title / Expense</th>
                            <th>Category</th>
                            <th>Payment Mode</th>
                            <th>Notes</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($item["expense_date"]); ?></td>
                                <td><?php echo htmlspecialchars($item["title"]); ?></td>
                                <td><?php echo htmlspecialchars($item["category"]); ?></td>
                                <td><?php echo htmlspecialchars($item["payment_mode"]); ?></td>
                                <td><?php echo htmlspecialchars(!empty($item["notes"]) ? $item["notes"] : "-"); ?></td>
                                <td class="amount-cell">₹<?php echo number_format((float) $item["amount"], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                No transactions found. Start by <a href="addexpense.php">adding an expense</a>.
            </div>
        <?php endif; ?>
    </div>

    <footer class="main-footer">
        <div class="footer-grid">
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="#">Features</a></li>
                    <li><a href="#">Pricing</a></li>
                    <li><a href="#">About</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Support</h4>
                <ul>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Invoices</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Contact</h4>
                <p>+91 98765 43210</p>
                <p>support@expensemanager.com</p>
                <div class="social-icons">
                    <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Expense Manager App. All rights reserved.</p>
        </div>
    </footer>

    <script>
        (async function () {
            const saved = JSON.parse(localStorage.getItem("expenseUserProfile") || "null");
            const navNameEl = document.getElementById("nav-user-name");
            if (navNameEl && saved && saved.name) {
                navNameEl.innerText = saved.name;
            }

            const hasPhpSession = <?php echo $hasSessionUser ? "true" : "false"; ?>;
            if (!hasPhpSession) {
                if (saved && saved.email) {
                    try {
                        const res = await fetch("sync_profile.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({
                                name: (saved.name || "").trim(),
                                email: saved.email.trim()
                            })
                        });
                        const data = await res.json();
                        if (data && data.ok) {
                            window.location.reload();
                            return;
                        }
                    } catch (e) {}
                }
                window.location.href = "profile.html";
            }
        })();
    </script>
    <script>
        (function () {
            function initMobileMenu() {
                var btn = document.getElementById("menuToggle");
                var menu = document.getElementById("navlinks");
                if (!btn || !menu) return;

                btn.onclick = function (e) {
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                    menu.classList.toggle("active");
                };

                document.addEventListener("click", function (e) {
                    if (!menu.contains(e.target) && !btn.contains(e.target)) {
                        menu.classList.remove("active");
                    }
                });
            }

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", initMobileMenu);
            } else {
                initMobileMenu();
            }
        })();
    </script>
</body>
</html>