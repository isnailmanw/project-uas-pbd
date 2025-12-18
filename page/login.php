<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Inventori.ID</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #E0BBE4, #957DAD);
      height: 100vh;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-card {
      background: #ffffff;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      width: 380px;
      padding: 40px 35px;
    }
    .login-card h3 {
      font-weight: 600;
      color: #6B21A8;
      text-align: center;
      margin-bottom: 30px;
      font-size: 24px;
    }
    .form-label {
      color: #6B7280;
      font-weight: 500;
    }
    .form-control {
      border-radius: 12px;
      padding: 12px;
      border: 1px solid #d1d5db;
      background-color: #f3f4f6;
      font-size: 14px;
    }
    .btn-login {
      background: #9333EA;
      border: none;
      color: white;
      width: 100%;
      padding: 12px;
      border-radius: 12px;
      font-weight: 600;
      margin-top: 10px;
      text-transform: uppercase;
      transition: 0.3s ease;
    }
    .btn-login:hover {
      background: #7e22ce;
      box-shadow: 0 6px 14px rgba(147, 51, 234, 0.3);
      transform: translateY(-2px);
    }
    .text-muted {
      color: #6B21A8 !important;
      font-size: 14px;
    }
    .text-muted a {
      color: #6B21A8;
      text-decoration: none;
      font-weight: 500;
    }
    .text-muted a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="login-card" data-aos="zoom-in">
    <h3>🔒 Login</h3>
    <form action="dashboard.php" method="POST">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
      </div>
      <button type="submit" class="btn-login">Login</button>
    </form>
    <p class="text-center text-muted mt-3">Belum punya akun? <a href="#">Daftar</a></p>
    <p class="text-center text-muted mt-1">© <?= date('Y') ?> Inventori.ID</p>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>AOS.init({ duration: 800, once: true });</script>
</body>
</html>
