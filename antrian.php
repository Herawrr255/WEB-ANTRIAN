<?php
session_start();

$ADMIN_PASS = 'admin123';
$dataFile = __DIR__ . '/queue.json';

function initData($file) {
    if (!file_exists($file)) {
        $initial = ['last'=>0,'queue'=>[],'current'=>null];
        file_put_contents($file, json_encode($initial, JSON_PRETTY_PRINT));
    }
}

function readData($file){
    $data = json_decode(@file_get_contents($file), true);
    if (!is_array($data)) {
        return ['last'=>0,'queue'=>[],'current'=>null];
    }
    return $data;
}

function writeData($file,$data){
    file_put_contents($file,json_encode($data,JSON_PRETTY_PRINT),LOCK_EX);
}

initData($dataFile);

$action = $_GET['action'] ?? null;

if($action){
    header('Content-Type: application/json');
    $data = readData($dataFile);

    if($action === 'take'){
        $data['last']++;
        $number = $data['last'];
        $data['queue'][] = $number;
        writeData($dataFile,$data);

        echo json_encode([
            'success'=>true,
            'number'=>$number,
            'position'=>count($data['queue'])
        ]);
        exit;
    }

    if($action === 'status'){
        echo json_encode(['success'=>true,'data'=>$data]);
        exit;
    }

    if($action === 'next'){
        $pass = $_GET['pass'] ?? '';
        if($pass !== $ADMIN_PASS){
            echo json_encode(['success'=>false,'error'=>'Unauthorized']);
            exit;
        }

        if(count($data['queue']) === 0){
            echo json_encode(['success'=>false,'error'=>'Queue kosong']);
            exit;
        }

        $next = array_shift($data['queue']);
        $data['current'] = $next;
        writeData($dataFile,$data);

        echo json_encode(['success'=>true,'current'=>$next]);
        exit;
    }

    if($action === 'reset'){
        $pass = $_GET['pass'] ?? '';
        if($pass !== $ADMIN_PASS){
            echo json_encode(['success'=>false,'error'=>'Unauthorized']);
            exit;
        }

        $data = ['last'=>0,'queue'=>[],'current'=>null];
        writeData($dataFile,$data);

        echo json_encode(['success'=>true]);
        exit;
    }

    echo json_encode(['success'=>false,'error'=>'Unknown action']);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Aplikasi Antrian</title>
<style>
body{font-family:Arial;max-width:900px;margin:20px auto}
.card{border:1px solid #ccc;padding:15px;border-radius:8px;margin-bottom:20px}
button{padding:8px 12px;cursor:pointer}
#current{font-size:40px;font-weight:bold}
</style>
</head>
<body>

<h1>Aplikasi Antrian</h1>

<div class="card">
    <h2>Ambil Nomor</h2>
    <button onclick="takeNumber()">Ambil Nomor</button>
    <p>Nomor Anda: <span id="myNumber">-</span></p>
    <p>Posisi: <span id="myPosition">-</span></p>

    <h3>Daftar Menunggu</h3>
    <ul id="waitingList"></ul>
</div>

<div class="card">
    <h2>Sekarang Dipanggil</h2>
    <div id="current">-</div>

    <h3>Admin</h3>
    <input type="password" id="adminPass" placeholder="Password Admin">
    <button onclick="callNext()">Panggil Berikutnya</button>
    <button onclick="resetQueue()">Reset</button>
    <p id="adminMsg"></p>
</div>

<script>
let myNumber = null;

function takeNumber(){
    fetch('?action=take')
    .then(r=>r.json())
    .then(j=>{
        if(j.success){
            myNumber = j.number;
            document.getElementById('myNumber').textContent = j.number;
            document.getElementById('myPosition').textContent = j.position;
        }
        refreshStatus();
    });
}

function callNext(){
    const pass = document.getElementById('adminPass').value;
    fetch('?action=next&pass='+encodeURIComponent(pass))
    .then(r=>r.json())
    .then(j=>{
        document.getElementById('adminMsg').textContent =
            j.success ? 'Memanggil: '+j.current : j.error;
        refreshStatus();
    });
}

function resetQueue(){
    const pass = document.getElementById('adminPass').value;
    fetch('?action=reset&pass='+encodeURIComponent(pass))
    .then(r=>r.json())
    .then(j=>{
        document.getElementById('adminMsg').textContent =
            j.success ? 'Antrian direset' : j.error;
        if(j.success){
            myNumber = null;
            document.getElementById('myNumber').textContent='-';
            document.getElementById('myPosition').textContent='-';
        }
        refreshStatus();
    });
}

function refreshStatus(){
    fetch('?action=status')
    .then(r=>r.json())
    .then(j=>{
        const d = j.data;
        document.getElementById('current').textContent =
            d.current === null ? '-' : d.current;

        const ul = document.getElementById('waitingList');
        ul.innerHTML = '';
        d.queue.forEach(n=>{
            const li = document.createElement('li');
            li.textContent = n;
            ul.appendChild(li);
        });

        if(myNumber){
            const pos = d.queue.indexOf(myNumber);
            document.getElementById('myPosition').textContent =
                pos === -1 ?
                (d.current===myNumber ? 'Sudah dipanggil' : '-') :
                (pos+1);
        }
    });
}

refreshStatus();
setInterval(refreshStatus,3000);
</script>

</body>
</html>