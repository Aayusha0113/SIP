<?php
// dashboard.php
require_once __DIR__ . '/auth.php';
require_login(['admin']);

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch totals safely
$result = $conn->query("SELECT COUNT(DISTINCT company_name) AS total FROM dashboard_companies");
$row = $result->fetch_assoc();
$totalCompanies = $row['total'];

$result = $conn->query("SELECT COUNT(DISTINCT sip_number) AS total FROM dashboard_companies");
$row = $result->fetch_assoc();
$totalSIPs = $row['total'];

$result = $conn->query("SELECT COUNT(*) AS total FROM dashboard_companies");
$row = $result->fetch_assoc();
$totalFiles = $row['total'];

// Helper function to normalize SIP number for display
function normalizeSipDisplay($sip) {
    $sip = trim($sip ?? '');
    if ($sip === '') return '';
    // Remove any existing "SIP" prefix (case insensitive)
    $sip = preg_replace('/^sip\s*/i', '', $sip);
    // Add "SIP" prefix
    return 'SIP' . $sip;
}

// Fetch all companies ordered by numeric SIP number
// Extract numeric part for sorting (handles both "SIP500" and "500" formats)
$docs = $conn->query("SELECT * FROM dashboard_companies ORDER BY 
    CAST(
        CASE 
            WHEN UPPER(LEFT(sip_number, 3)) = 'SIP' THEN SUBSTRING(sip_number, 4)
            ELSE sip_number
        END AS UNSIGNED
    ) ASC");

// Fetch all companies for filter dropdown
$companies = $conn->query("SELECT DISTINCT company_name FROM dashboard_companies ORDER BY company_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<title>NTC SIP Documents Dashboard</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f8; margin:0; color: #08386dff; }
header {
    background-color: #ffffff;
    padding: 12px 20px;
    border-bottom: 1px solid #e5e7eb;
}

header img {
    width: 70px;
}
.breadcrumb {
    max-width: 1200px;
    margin: 15px auto 0;
    padding: 0 30px;
    font-size: 14px;
    color: #6b7280;
}

.breadcrumb a {
    color: #2563eb;
    text-decoration: none;
    font-weight: 500;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

main { padding:20px 30px; max-width:1200px; margin:auto; }
.btn { display:inline-flex; align-items:center; gap:6px; padding:10px 14px; border-radius:6px; font-weight:600; text-decoration:none; cursor:pointer; }
.btn-secondary { background:#6c757d; color:#fff; }
.btn-secondary:hover { background:#5a6268; }
.me-2 { margin-right:8px; }




/* Make table responsive */
.table-wrapper {
    overflow-x: auto;
    margin-bottom: 100px; /* ensures gap for floating button */
    position: relative;
}

/* Floating button adjustments for scroll behavior */
.floating-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: #6c757d;
    color: #fff;
    padding: 12px 16px;
    border-radius: 8px;
    text-decoration: none;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    z-index: 50;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.3s, visibility 0.3s;
}
.floating-btn.hidden {
    opacity: 0;
    visibility: hidden;
}

/* Table adjustments for tablets and small screens */
@media (max-width: 768px) {
    table th, table td {
        padding: 8px 10px;
        font-size: 12px;
    }
    .stats { flex-direction: column; gap: 10px; } /* stats boxes stack */
}

/* Table adjustments for very small devices (phones) */
@media (max-width: 480px) {
    table th, table td {
        padding: 6px 8px;
        font-size: 11px;
    }
    table thead {
        display: none; /* hide header for card-like rows */
    }
    table tbody tr {
        display: block;
        margin-bottom: 12px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        padding: 8px;
    }
    table tbody tr td {
        display: flex;
        justify-content: space-between;
        padding: 6px 8px;
        text-align: left;
        font-size: 11px;
        border-bottom: 1px solid #f0f0f0;
    }
    table tbody tr td:last-child {
        border-bottom: none;
    }
}



.stats { display:flex; justify-content:center; gap:20px; margin-bottom:20px; flex-wrap:wrap; }
.stat-box { color:white; padding:15px 20px; border-radius:8px; width:160px; text-align:center; font-weight:bold; }
.stat-box.blue { background: #003366; }
.controls { display:flex; flex-direction:column; gap:10px; margin-bottom:15px; }
.filter { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
select, input[type="text"] { padding:5px 8px; border-radius:5px; border:1px solid #ced4da; color:#003366; font-weight:500; }
button.import-btn, a.import-btn { padding:6px 12px; border:none; border-radius:5px; background:#ebe05fdd; color:#08386dff; cursor:pointer; font-weight:bold; text-decoration:none; }
button.import-btn:hover, a.import-btn:hover { background:#f0d84c; }

.action-popover { position:absolute; display:none; flex-wrap:wrap; gap:8px; padding:8px 10px; background:#fff; border:1px solid #d9d9d9; border-radius:6px; box-shadow:0 8px 20px rgba(0,0,0,0.12); z-index:10; transform:translateY(-50%); }
.action-popover button { padding:6px 10px; border:none; border-radius:4px; font-weight:600; cursor:pointer; }
.action-edit { background:#2a71d0; color:#fff; }
.action-delete { background:#d9534f; color:#fff; }
.action-cancel { background:#6c757d; color:#fff; }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center; z-index:20; }
.modal { background:#fff; padding:24px 28px; border-radius:10px; box-shadow:0 15px 30px rgba(0,0,0,0.2); max-width:320px; text-align:center; }
.modal p { margin-bottom:20px; font-weight:600; color:#08386dff; }
.modal-actions { display:flex; justify-content:center; gap:10px; flex-wrap:wrap; }
.modal-actions button { padding:8px 14px; border:none; border-radius:5px; font-weight:bold; cursor:pointer; }
.modal-confirm { background:#d9534f; color:#fff; }
.modal-cancel { background:#6c757d; color:#fff; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05); font-size:14px; }
th, td { padding:12px 15px; text-align:center; border-bottom:1px solid #dee2e6; }
th { background-color:#003366; color:#fff; font-weight:600; }
tr:nth-child(even) { background:#f8f9fa; }
tr:hover td { background:#e6f0fa; }
tbody tr.selected { background:#fff8da; }
a.preview-btn { padding:4px 10px; border-radius:4px; font-weight:bold; text-decoration:none; background:#17a2b8; color:white; }
a.preview-btn:hover { background:#138496; }

</style>
</head>
<body>


<header>
    
        <div style="text-align:center;">
            <img src="logo.jpg" alt="NTC Logo">
            <h2>NTC SIP Documents Dashboard</h2>
        </div>
    </div>
</header>

<nav class="breadcrumb">
    <a href="admin_dashboard.php">Dashboard</a>
    <span>›</span>
    <span>SIP Documents</span>
</nav>


<main>

    <div class="stats">
        <div class="stat-box blue"><?= $totalCompanies ?><br>Total Companies</div>
        <div class="stat-box blue"><?= $totalSIPs ?><br>Total SIP Numbers</div>
        <div class="stat-box blue"><?= $totalFiles ?><br>Total Files</div>
    </div>

    <div class="controls">
    <div class="filter">
        <label for="companyFilter">Filter by Company:</label>
        <select id="companyFilter" onchange="filterCompany()">
            <option value="">-- All Companies --</option>
            <?php while ($c = $companies->fetch_assoc()) { ?>
                <option value="<?= htmlspecialchars($c['company_name']) ?>">
                    <?= htmlspecialchars($c['company_name']) ?>
                </option>
            <?php } ?>
        </select>

        <label for="searchOption">Search by:</label>
        <select id="searchOption">
            <option value="file">File.No</option>
            <option value="sip">SIP Number</option>
            <option value="dn">D.N</option>
            <option value="company">Company Name</option>
        </select>

        <input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Type to search..." style="min-width:180px;">

    </div>
    </div>

    <div class="table-wrapper">
    <table id="docsTable">
        <thead>
            <tr>
                <th>File.No</th>
                <th>SIP Number</th>
                <th>D.N</th>
                <th>Company Name</th>
                <th>View</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $docs->fetch_assoc()) { 
                $displaySip = normalizeSipDisplay($row['sip_number']);
                $originalSip = $row['sip_number'];
            ?>
                <tr data-original-sip="<?= htmlspecialchars($originalSip) ?>">
                    <td><?= htmlspecialchars($row['file_no'] ?? '') ?></td> <!-- File.No -->
                    <td><?= htmlspecialchars($displaySip) ?></td>
                    <td><?= htmlspecialchars($row['DN'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['company_name']) ?></td>
                    <td>
                        <a class="preview-btn" href="view_dashboard.php?sip=<?= urlencode($originalSip) ?>">View</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    <div id="rowActions" class="action-popover">
        <button id="editBtn" class="action-edit">Edit</button>
        <button id="deleteBtn" class="action-delete">Delete</button>
        <button id="cancelSelectionBtn" class="action-cancel">Cancel</button>
    </div>
    </div>

    <div id="confirmOverlay" class="modal-overlay">
        <div class="modal">
            <p id="confirmMessage">Are you sure?</p>
            <div class="modal-actions">
                <button id="confirmDeleteBtn" class="modal-confirm">Delete</button>
                <button id="cancelDeleteBtn" class="modal-cancel">Cancel</button>
            </div>
        </div>
    </div>

    <script>
    const tableBody = document.querySelector('#docsTable tbody');
    const popover = document.getElementById('rowActions');
    const editBtn = document.getElementById('editBtn');
    const deleteBtn = document.getElementById('deleteBtn');
    const cancelBtn = document.getElementById('cancelSelectionBtn');
    const confirmOverlay = document.getElementById('confirmOverlay');
    const confirmMessage = document.getElementById('confirmMessage');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    let selectedRow = null;
    let pendingDeleteSip = null;

    function filterCompany() {
        const filter = document.getElementById('companyFilter').value.toLowerCase();
        const rows = document.querySelectorAll('#docsTable tbody tr');
        rows.forEach(row => {
            row.style.display = row.cells[3].textContent.toLowerCase().includes(filter) ? '' : 'none';
        });
    }

  function searchTable() {
    const input = document.getElementById('searchInput').value.trim();
    const option = document.getElementById('searchOption').value;
    const rows = document.querySelectorAll('#docsTable tbody tr');

    const searchDN = parseInt(input, 10);

    rows.forEach(row => {
        let showRow = false;

        if (option === 'file') {
            showRow = row.cells[0].textContent
                .toLowerCase()
                .includes(input.toLowerCase());
        }

        else if (option === 'sip') {
            showRow = row.cells[1].textContent
                .toLowerCase()
                .includes(input.toLowerCase());
        }

        else if (option === 'dn') {
            const dnRangeText = row.cells[2].textContent.trim(); // 42300-42400

            if (dnRangeText.includes('-') && !isNaN(searchDN)) {
                const [start, end] = dnRangeText.split('-').map(n => parseInt(n, 10));

                // 🔑 MAIN LOGIC
                showRow = searchDN >= start && searchDN <= end;
            }
        }

        else if (option === 'company') {
            showRow = row.cells[3].textContent
                .toLowerCase()
                .includes(input.toLowerCase());
        }

        row.style.display = showRow ? '' : 'none';
    });
}


    function clearSelection() {
        if (selectedRow) {
            selectedRow.classList.remove('selected');
            selectedRow = null;
        }
        popover.style.display = 'none';
    }

    function positionPopover(row) {
        const wrapper = document.querySelector('.table-wrapper');
        const wrapperRect = wrapper.getBoundingClientRect();
        const rowRect = row.getBoundingClientRect();
        const top = row.offsetTop + (row.offsetHeight / 2);
        const left = rowRect.right - wrapperRect.left - popover.offsetWidth - 16;
        popover.style.top = `${top}px`;
        popover.style.left = `${Math.max(10, left)}px`;
        popover.style.display = 'flex';
    }

    tableBody.addEventListener('click', (event) => {
        const previewLink = event.target.closest('.preview-btn');
        if (previewLink) return; // keep preview link behaviour
        const row = event.target.closest('tr');
        if (!row) return;
        if (selectedRow === row) {
            clearSelection();
            return;
        }
        if (selectedRow) selectedRow.classList.remove('selected');
        selectedRow = row;
        row.classList.add('selected');
        positionPopover(row);
    });

    cancelBtn.addEventListener('click', clearSelection);

    editBtn.addEventListener('click', () => {
        if (!selectedRow) return;
        const sip = selectedRow.dataset.originalSip;
        if (!sip) return;
        window.location.href = 'import.php?sip=' + encodeURIComponent(sip);
    });

    function showDeleteModal(sip) {
        pendingDeleteSip = sip;
        confirmMessage.textContent = `Are you sure you want to delete ${sip}?`;
        confirmOverlay.style.display = 'flex';
    }

    function hideDeleteModal() {
        confirmOverlay.style.display = 'none';
        pendingDeleteSip = null;
    }

    deleteBtn.addEventListener('click', () => {
        if (!selectedRow) return;
        const sip = selectedRow.dataset.originalSip;
        if (!sip) return;
        showDeleteModal(sip);
    });

    cancelDeleteBtn.addEventListener('click', hideDeleteModal);

    confirmDeleteBtn.addEventListener('click', () => {
        if (!pendingDeleteSip) return;
        fetch('delete_company.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ sip: pendingDeleteSip })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (selectedRow) {
                    selectedRow.remove();
                    selectedRow = null;
                }
                popover.style.display = 'none';
            } else {
                throw new Error(data.error || 'Delete failed');
            }
        })
        .catch(err => alert('Error deleting company: ' + err.message))
        .finally(() => hideDeleteModal());
    });

    let lastScrollTop = 0;
const floatingBtn = document.querySelector('.floating-btn');
const tableWrapper = document.querySelector('.table-wrapper');

window.addEventListener('scroll', function() {
    const st = window.pageYOffset || document.documentElement.scrollTop;

    if (st > lastScrollTop) {
        // scrolling down
        const tableBottom = tableWrapper.getBoundingClientRect().bottom;
        const viewportHeight = window.innerHeight;
        if (tableBottom < viewportHeight - 100) {
            floatingBtn.classList.add('hidden');
        } else {
            floatingBtn.classList.remove('hidden');
        }
    } else {
        // scrolling up
        floatingBtn.classList.remove('hidden');
    }

    lastScrollTop = st <= 0 ? 0 : st;
});
    </script>

</main>
<!-- Floating Go Back Button -->
<a href="javascript:void(0);" onclick="history.back();" class="floating-btn">
    <i class="fa fa-arrow-left me-2"></i>
</a>

</body>
</html>

<?php $conn->close(); ?>