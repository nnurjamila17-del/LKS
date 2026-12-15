<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
$user = current_user();
$isCustomer = $user !== null && $user['role'] === 'customer';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Coffee Match | Kala Rasa</title>
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0
    }

    body {
        font-family: Arial, sans-serif;
        min-height: 100vh;
        padding: 25px 15px;
        color: #fff5e9;
        background: linear-gradient(145deg, #21150f, #503522, #25170f);
    }

    .container {
        max-width: 570px;
        margin: auto
    }

    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px
    }

    .logo {
        font-size: 20px;
        font-weight: bold;
        color: #f3c995;
        letter-spacing: 2px
    }

    .back {
        color: #f3c995;
        text-decoration: none;
        border: 1px solid #98704e;
        padding: 9px 14px;
        border-radius: 20px
    }

    .hero {
        text-align: center;
        margin-bottom: 22px
    }

    .hero .cup {
        font-size: 58px
    }

    .hero h1 {
        font-size: 36px;
        color: #f3c995;
        margin: 8px 0
    }

    .hero p {
        color: #d7bda4;
        font-size: 14px
    }

    .stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-bottom: 18px
    }

    .stat {
        background: #ffffff12;
        border: 1px solid #ffffff20;
        border-radius: 15px;
        padding: 15px 5px;
        text-align: center
    }

    .stat small {
        display: block;
        color: #d6b99e;
        margin-bottom: 7px
    }

    .stat strong {
        font-size: 23px;
        color: #f3c995
    }

    .panel {
        background: #fff8ed;
        color: #422c1e;
        border-radius: 24px;
        padding: 22px;
        box-shadow: 0 15px 40px #0005
    }

    .panel h2 {
        text-align: center;
        font-size: 20px;
        margin-bottom: 8px
    }

    .desc {
        text-align: center;
        color: #806a58;
        font-size: 13px;
        margin-bottom: 20px
    }

    .board {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px
    }

    .tile {
        aspect-ratio: 1;
        border: 0;
        border-radius: 14px;
        background: linear-gradient(145deg, #855a3b, #503421);
        color: white;
        font-size: 32px;
        cursor: pointer;
        box-shadow: 0 4px 0 #352217;
        transition: transform .15s, background .2s;
    }

    .tile:hover {
        transform: translateY(-2px)
    }

    .tile.open,
    .tile.matched {
        background: #f0dfca;
        color: #4b3020;
        box-shadow: none;
        border: 2px solid #c49a70
    }

    .tile.matched {
        background: #d9ead7;
        border-color: #80a77c;
        cursor: default
    }

    .actions {
        text-align: center;
        margin-top: 20px
    }

    button.start {
        border: 0;
        background: linear-gradient(135deg, #a56c40, #d19b63);
        color: white;
        padding: 13px 27px;
        border-radius: 25px;
        font-size: 15px;
        font-weight: bold;
        cursor: pointer;
    }

    .message {
        text-align: center;
        min-height: 25px;
        margin-top: 15px;
        font-weight: bold;
        color: #76502f
    }

    .overlay {
        text-align: center;
        padding: 25px 5px
    }

    .overlay .big {
        font-size: 60px;
        margin-bottom: 12px
    }

    .overlay h2 {
        font-size: 25px;
        margin-bottom: 10px
    }

    .overlay p {
        color: #806a58;
        line-height: 1.6;
        margin-bottom: 17px
    }

    .reward {
        background: #f1e1ce;
        border: 2px dashed #a8754d;
        padding: 15px;
        border-radius: 13px;
        margin-bottom: 17px
    }

    .reward strong {
        display: block;
        font-size: 25px;
        color: #86532f;
        margin-top: 7px
    }

    .hidden {
        display: none !important
    }

    footer {
        text-align: center;
        color: #c6a88e;
        font-size: 12px;
        margin-top: 22px
    }

    @media(max-width:380px) {
        .board {
            gap: 7px
        }

        .tile {
            font-size: 26px
        }

        .panel {
            padding: 15px
        }
    }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <div class="logo">☕ KALA RASA</div>
            <a class="back" href="<?= h(url($user ? (role_home($user['role']) ?? 'index.php') : 'index.php')) ?>">← Beranda</a>
        </header>

        <div class="hero">
            <div class="cup">☕</div>
            <h1>COFFEE MATCH</h1>
            <p>Temukan pasangan minuman favoritmu!</p>
        </div>

        <div class="stats">
            <div class="stat"><small>⭐ SKOR</small><strong id="score">0</strong></div>
            <div class="stat"><small>⏱ WAKTU</small><strong id="time">45</strong></div>
            <div class="stat"><small>✓ PASANGAN</small><strong id="pairs">0/8</strong></div>
        </div>

        <div class="panel">
            <div id="intro" class="overlay">
                <div class="big">🧋</div>
                <h2>Siap Bermain?</h2>
                <p>Buka dua kartu dan temukan gambar minuman yang sama. Kumpulkan skor sebanyak mungkin sebelum waktu
                    habis!</p>
                <button class="start" onclick="startGame()">MULAI BERMAIN</button>
            </div>

            <div id="game" class="hidden">
                <h2>🍰 Temukan Pasangannya!</h2>
                <p class="desc">Pilih dua kartu untuk mencocokkan gambar.</p>
                <div class="board" id="board"></div>
                <div class="message" id="message">Ayo temukan pasangan pertama!</div>
            </div>

            <div id="result" class="overlay hidden">
                <div class="big" id="resultIcon">🏆</div>
                <h2 id="resultTitle">Permainan Selesai!</h2>
                <p id="resultDesc">Terima kasih sudah bermain.</p>
                <div class="reward">
                    🎁 HADIAH KAMU
                    <strong id="rewardText">5% OFF</strong>
                    <p id="rewardCode"></p>
                </div>
                <button class="start" onclick="startGame()">MAIN LAGI ↻</button>
            </div>
        </div>
        <footer>© 2026 Kala Rasa Coffee Shop</footer>
    </div>

    <script>
    const pictures = ["☕", "🧋", "🥤", "🍵", "🥛", "🍫", "🍰", "🧁"];
    const IS_CUSTOMER = <?= $isCustomer ? 'true' : 'false' ?>;
    const IS_GUEST = <?= $user === null ? 'true' : 'false' ?>;
    const CSRF = <?= json_encode(csrf_token()) ?>;
    const CLAIM_URL = <?= json_encode(url('game_claim.php')) ?>;
    const LOGIN_URL = <?= json_encode(url('login.php')) ?>;

    function callServer(action, extra) {
        const body = new URLSearchParams(Object.assign({ action: action, csrf_token: CSRF }, extra || {}));
        return fetch(CLAIM_URL, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(r => r.json());
    }
    let cards = [],
        first = null,
        second = null,
        lock = false;
    let score = 0,
        pairs = 0,
        time = 45,
        timer = null,
        playing = false,
        turn = 0;

    function startGame() {
        clearInterval(timer);
        cards = [...pictures, ...pictures].sort(() => Math.random() - .5);
        score = 0;
        pairs = 0;
        time = 45;
        first = null;
        second = null;
        lock = false;
        turn++;
        playing = true;
        if (IS_CUSTOMER) callServer('start').catch(() => {});
        updateStats();

        document.getElementById("intro").classList.add("hidden");
        document.getElementById("result").classList.add("hidden");
        document.getElementById("game").classList.remove("hidden");
        document.getElementById("message").textContent = "Ayo temukan pasangan pertama!";

        const board = document.getElementById("board");
        board.innerHTML = "";

        cards.forEach((picture, index) => {
            const button = document.createElement("button");
            button.className = "tile";
            button.textContent = "?";
            button.setAttribute("aria-label", "Kartu tertutup");
            button.onclick = () => flip(button, index);
            board.appendChild(button);
        });

        timer = setInterval(() => {
            time--;
            updateStats();
            if (time <= 0) finish();
        }, 1000);
    }

    function updateStats() {
        document.getElementById("score").textContent = score;
        document.getElementById("time").textContent = time;
        document.getElementById("pairs").textContent = pairs + "/8";
    }

    function flip(button, index) {
        if (!playing || lock || button.classList.contains("open") || button.classList.contains("matched")) return;

        button.classList.add("open");
        button.textContent = cards[index];
        button.setAttribute("aria-label", "Kartu " + cards[index]);

        if (first === null) {
            first = {
                button,
                index
            };
            return;
        }

        second = {
            button,
            index
        };
        lock = true;

        if (cards[first.index] === cards[second.index]) {
            first.button.classList.add("matched");
            second.button.classList.add("matched");
            score += 20;
            pairs++;
            updateStats();
            document.getElementById("message").textContent = "🎉 Cocok! +20 poin";
            first = null;
            second = null;
            lock = false;

            if (pairs === 8) {
                setTimeout(finish, 500);
            }
        } else {
            score = Math.max(0, score - 5);
            updateStats();
            document.getElementById("message").textContent = "Belum cocok! Coba lagi.";
            const a = first,
                b = second;

            setTimeout(() => {
                a.button.classList.remove("open");
                b.button.classList.remove("open");
                a.button.textContent = "?";
                b.button.textContent = "?";
                a.button.setAttribute("aria-label", "Kartu tertutup");
                b.button.setAttribute("aria-label", "Kartu tertutup");
                first = null;
                second = null;
                lock = false;
            }, 750);
        }
    }

    function finish() {
        if (!playing) return;
        playing = false;
        clearInterval(timer);

        document.getElementById("game").classList.add("hidden");
        document.getElementById("result").classList.remove("hidden");

        let discount = 0;
        if (pairs === 8) discount = 15;
        else if (score >= 100) discount = 10;
        else if (score >= 40) discount = 5;

        document.getElementById("resultIcon").textContent =
            pairs === 8 ? "🏆" : "☕";
        document.getElementById("resultTitle").textContent =
            pairs === 8 ? "Luar Biasa!" : "Permainan Selesai!";
        document.getElementById("resultDesc").textContent =
            "Skor akhir: " + score + " poin. Kamu berhasil menemukan " + pairs + " dari 8 pasangan.";

        const rewardText = document.getElementById("rewardText");
        const rewardCode = document.getElementById("rewardCode");

        if (discount <= 0) {
            rewardText.textContent = "Belum ada hadiah";
            rewardCode.textContent = "Coba lagi untuk mendapatkan minimal 40 poin!";
            return;
        }

        rewardText.textContent = discount + "% DISKON";

        if (IS_CUSTOMER) {
            rewardCode.textContent = "Menyimpan hadiah ke akunmu...";
            callServer('claim', { pairs: pairs, score: score })
                .then(res => {
                    if (res.ok) {
                        rewardText.textContent = res.discount + "% DISKON";
                        rewardCode.textContent = "Kode: " + res.code + " (berlaku sampai " + res.expires +
                            "). Pakai saat checkout di Keranjang.";
                    } else {
                        rewardText.textContent = "Belum bisa diklaim";
                        rewardCode.textContent = res.error || "Terjadi kesalahan.";
                    }
                })
                .catch(() => { rewardCode.textContent = "Gagal terhubung ke server."; });
        } else if (IS_GUEST) {
            rewardCode.innerHTML = 'Login sebagai pelanggan untuk mengklaim hadiah. <a href="' + LOGIN_URL + '">Login</a>';
        } else {
            rewardCode.textContent = "Hadiah hanya dapat diklaim oleh akun pelanggan.";
        }
    }
    </script>
</body>

</html>