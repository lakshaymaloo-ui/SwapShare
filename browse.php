<?php
session_start();

// DB CONNECTION
$db_host='localhost';
$db_user='root';
$db_pass='4444';
$db_name='swapshare_db';

$conn = mysqli_connect($db_host,$db_user,$db_pass,$db_name);
if(!$conn){
    die("DB Connection Failed: ".mysqli_connect_error());
}

// AJAX REQUEST HANDLER
if(isset($_POST['action']) && $_POST['action'] === 'send_request'){
    header("Content-Type: application/json");

    if(!isset($_SESSION['user_id'])){
        echo json_encode(["status"=>"error","msg"=>"Please log in to request swaps."]);
        exit;
    }

    $item_id = intval($_POST['item_id']);
    $sender = intval($_SESSION['user_id']);

    // Get item owner
    $q = mysqli_query($conn, "SELECT user_id FROM items WHERE id=$item_id LIMIT 1");
    if(mysqli_num_rows($q)==0){
        echo json_encode(["status"=>"error","msg"=>"Item does not exist"]);
        exit;
    }

    $row = mysqli_fetch_assoc($q);
    $receiver = $row['user_id'];

    if($receiver == $sender){
        echo json_encode(["status"=>"error","msg"=>"You cannot request your own item!"]);
        exit;
    }

    // Check if request already exists
    $check = mysqli_query($conn, "SELECT * FROM swap_requests 
                                  WHERE item_id=$item_id 
                                  AND sender_id=$sender 
                                  AND status='pending'");
    if(mysqli_num_rows($check)>0){
        echo json_encode(["status"=>"error","msg"=>"Request already pending!"]);
        exit;
    }

    mysqli_query($conn, "INSERT INTO swap_requests (item_id,sender_id,receiver_id) 
                         VALUES ($item_id,$sender,$receiver)");

    echo json_encode(["status"=>"success","msg"=>"Swap request sent!"]);
    exit;
}

// FETCH ITEMS
$items = [];
$res = mysqli_query($conn, "SELECT items.*, users.username 
                            FROM items 
                            JOIN users ON items.user_id = users.id
                            ORDER BY items.created_at DESC");

if($res){
    while($r = mysqli_fetch_assoc($res)){
        $items[] = $r;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>EasySwap — Browse Items</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- UNIQUE BROWSE PAGE STYLES -->
<style>
:root{
  --g1:#00DBDE;
  --g2:#FC00FF;
}
body{
  background: linear-gradient(135deg, var(--g1), var(--g2));
  font-family: 'Inter', sans-serif;
  padding-top: 80px;
  color: #fff;
}

/* NAVBAR */
.navbar{
  background: linear-gradient(90deg,#7F00FF,#56CCF2);
  backdrop-filter: blur(10px);
  box-shadow: 0 6px 20px rgba(0,0,0,0.35);
}

/* GRID CARD */
.item-card{
  background: rgba(255,255,255,0.10);
  border-radius: 14px;
  padding: 12px;
  transition: 0.2s;
  backdrop-filter: blur(8px);
  box-shadow: 0 10px 35px rgba(0,0,0,0.25);
}
.item-card:hover{
  transform: translateY(-5px);
}

/* ITEM IMAGE */
.item-img{
  width: 100%;
  height: 180px;
  object-fit: cover;
  border-radius: 10px;
}

/* GLOW BUTTON */
.btn-glow{
  background: linear-gradient(90deg,#56CCF2,#00F5A0);
  border: none;
  font-weight: 600;
  color: #000;
  border-radius: 10px;
}
.btn-outline{
  border: 1px solid rgba(255,255,255,0.3);
  color: #fff;
  border-radius: 10px;
}

.toast-container{
    position: fixed;
    top: 100px;
    right: 20px;
    z-index: 9999;
}

</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container">

    <a class="navbar-brand text-white fw-bold fs-3" href="index.php">⚡ EasySwap</a>

    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto">

        <li class="nav-item"><a class="nav-link text-white" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link active text-warning fw-bold" href="browse.php">Browse</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="add_item.php">Add Item</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="swap_requests.php">Requests</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="my_requests.php">My Requests</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="chats.php">Chat</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="profile.php">Profile</a></li>

        <li class="nav-item">
            <a class="nav-link text-warning fw-bold" href="login.php?logout=1">Logout</a>
        </li>

      </ul>
    </div>

  </div>
</nav>


<div class="container" style="max-width:1100px;">

  <h2 class="fw-bold mb-3">Explore Items 🔍</h2>

  <div class="row g-4">

    <?php if(empty($items)): ?>
      <div class="col-12">
        <div class="alert alert-light text-dark">
          No items yet. Be the first to add!
        </div>
      </div>
    <?php endif; ?>

    <?php foreach($items as $it): ?>

      <div class="col-sm-6 col-md-4">
        <div class="item-card">

          <img src="<?= $it['image'] ?: 'https://images.unsplash.com/photo-1526312426976-3d0bd0e0d2e7?q=80' ?>"
               class="item-img">

          <h5 class="mt-2"><?= htmlspecialchars($it['title']) ?></h5>
          <small>By <b><?= htmlspecialchars($it['username']) ?></b></small><br>
          <small class="text-white-50"><?= htmlspecialchars($it['category']) ?></small>

          <p class="mt-2" style="font-size:14px;">
            <?= substr(htmlspecialchars($it['description']),0,60) ?>...
          </p>

          <div class="d-flex gap-2 mt-2">
            <button class="btn btn-glow btn-sm w-100"
                    onclick="sendSwapRequest(<?= $it['id'] ?>)">
              Request Swap
            </button>
          </div>

        </div>
      </div>

    <?php endforeach; ?>

  </div>
</div>


<!-- TOASTS -->
<div class="toast-container" id="toastArea"></div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function showToast(msg, success=true){
    const toast = document.createElement("div");
    toast.className = "toast align-items-center text-bg-" + (success ? "success" : "danger") + " border-0 show";
    toast.role = "alert";

    toast.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${msg}</div>
        <button type="button" class="btn-close btn-close-white m-auto me-2" onclick="this.parentElement.parentElement.remove()"></button>
      </div>
    `;

    document.getElementById("toastArea").appendChild(toast);

    setTimeout(() => toast.remove(), 3500);
}

function sendSwapRequest(itemId){
    fetch("browse.php", {
        method:"POST",
        headers:{"Content-Type":"application/x-www-form-urlencoded"},
        body:"action=send_request&item_id="+itemId
    })
    .then(res => res.json())
    .then(data => {
        showToast(data.msg, data.status === "success");
    });
}
</script>

</body>
</html>
