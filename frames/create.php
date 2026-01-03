<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Frame Avatar Creator</title>

  <!-- Design System (Phase 1 & 4) -->
  <link rel="stylesheet" href="../public/assets/css/design-tokens.css">
  <link rel="stylesheet" href="../public/assets/css/utilities.css">
  <link rel="stylesheet" href="../public/assets/css/animations.css">
  <link rel="stylesheet" href="../public/assets/css/components.css">
  <link rel="stylesheet" href="../public/assets/css/frame-creator.css">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css">
  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
  <style>
    :root {
      --primary-color: #5271ff;
      --secondary-color: #3b5bf7;
      --accent-color: #ffb65d;
      --text-color: #2b3044;
      --text-muted: #606580;
      --light-gray: #eaecf4;
      --bg-color: #f8f9fc;
      --card-bg: #ffffff;
      --border-radius: 12px;
      --shadow: 0 8px 20px rgba(130, 144, 175, 0.12);
      --transition: all 0.3s ease;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background-color: var(--bg-color);
      color: var(--text-color);
      line-height: 1.6;
      padding: 20px;
    }

    .main-wrapper {
      max-width: 1200px;
      margin: 0 auto;
      display: flex;
      flex-wrap: wrap;
      gap: 30px;
      justify-content: center;
    }

    .card {
      background: var(--card-bg);
      border-radius: var(--border-radius);
      box-shadow: var(--shadow);
      overflow: hidden;
      transition: var(--transition);
      border: none;
    }

    .card:hover {
      box-shadow: 0 12px 28px rgba(130, 144, 175, 0.2);
      transform: translateY(-5px);
    }

    .form-wrapper, .right-frames {
      flex: 1;
      min-width: 320px;
      max-width: 520px;
    }

    .card-header {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      padding: 24px 28px;
      border-bottom: none;
    }

    .card-body {
      padding: 28px;
    }

    h1, h2 {
      margin: 0;
      font-weight: 700;
      letter-spacing: -0.01em;
    }

    h1 {
      font-size: 24px;
    }

    h2 {
      font-size: 20px;
    }

    /* Form Elements */
    label {
      font-weight: 600;
      color: var(--text-color);
      margin-bottom: 8px;
      display: block;
    }

    .form-control {
      width: 100%;
      padding: 12px 16px;
      font-size: 15px;
      background-color: #f9fafc;
      border: 1px solid var(--light-gray);
      border-radius: 10px;
      transition: var(--transition);
      margin-bottom: 18px;
    }

    .form-control:focus {
      background-color: #fff;
      border-color: var(--primary-color);
      box-shadow: 0 0 0 3px rgba(82, 113, 255, 0.15);
      outline: none;
    }

    textarea.form-control {
      resize: vertical;
      min-height: 100px;
    }

    .is-invalid {
      border-color: #dc3545 !important;
      background-color: #fff9f9;
    }

    .btn {
      display: inline-block;
      font-weight: 600;
      text-align: center;
      border: none;
      padding: 12px 24px;
      font-size: 16px;
      border-radius: 10px;
      cursor: pointer;
      transition: var(--transition);
      box-shadow: 0 4px 12px rgba(82, 113, 255, 0.15);
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
    }

    .btn-primary:hover {
      background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(82, 113, 255, 0.25);
    }

    .btn-accent {
      background: linear-gradient(135deg, #ffcd82, var(--accent-color));
      color: #333;
    }

    .btn-accent:hover {
      background: linear-gradient(135deg, var(--accent-color), #ffcd82);
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(255, 182, 93, 0.25);
    }

    .btn-block {
      width: 100%;
      margin-bottom: 16px;
    }

    /* File input styling */
    .file-input-wrapper {
      position: relative;
      margin-bottom: 24px;
    }

    .file-input-wrapper input[type="file"] {
      opacity: 0;
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      cursor: pointer;
      z-index: 2;
    }

    .file-input-label {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 15px;
      background-color: #f9fafc;
      border: 2px dashed var(--light-gray);
      border-radius: 10px;
      text-align: center;
      color: var(--text-muted);
      transition: var(--transition);
    }

    .file-input-wrapper:hover .file-input-label {
      border-color: var(--primary-color);
      color: var(--primary-color);
    }

    .file-input-icon {
      font-size: 24px;
      margin-right: 12px;
    }

    /* Frame list */
    .right-frames-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    select.form-select {
      padding: 8px 12px;
      border-radius: 8px;
      border: 1px solid var(--light-gray);
      background-color: #fff;
      color: var(--text-color);
      font-size: 14px;
      max-width: 150px;
    }

    #frame-search-form {
      display: flex;
      margin-bottom: 20px;
    }

    #frame-search-form input[type="text"] {
      flex: 1;
      border-top-right-radius: 0;
      border-bottom-right-radius: 0;
      margin-bottom: 0;
    }

    #frame-search-form button {
      border-top-left-radius: 0;
      border-bottom-left-radius: 0;
      padding: 12px 16px;
      background-color: var(--primary-color);
      color: white;
    }

    .frame-list-scroll {
      max-height: 590px;
      overflow-y: auto;
      border-radius: 12px;
      background-color: #fff;
      padding: 12px;
    }

    .frame-item {
      display: flex;
      align-items: center;
      padding: 16px;
      border-radius: 10px;
      margin-bottom: 12px;
      background-color: #f9fafc;
      transition: var(--transition);
    }

    .frame-item:hover {
      background-color: #f0f2f9;
      transform: translateY(-2px);
    }

    .frame-thumb {
      width: 70px;
      height: 70px;
      object-fit: cover;
      border-radius: 10px;
      margin-right: 16px;
      border: 2px solid white;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .frame-info {
      flex: 1;
    }

    .frame-title {
      font-weight: bold;
      font-size: 16px;
      margin-bottom: 4px;
      color: var(--text-color);
    }

    .frame-desc {
      font-size: 14px;
      color: var(--text-muted);
      margin-bottom: 6px;
    }

    .frame-author {
      font-size: 14px;
      color: var(--text-muted);
      display: flex;
      align-items: center;
      margin-bottom: 6px;
    }

    .frame-author i, .frame-date i {
      margin-right: 5px;
      color: var(--primary-color);
    }

    .frame-meta {
      display: flex;
      gap: 12px;
      font-size: 13px;
      color: var(--text-muted);
    }

    .frame-date {
      display: flex;
      align-items: center;
    }

    .frame-action {
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .frame-btn {
      font-size: 14px;
      padding: 8px 16px;
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      border-radius: 8px;
      text-decoration: none;
      transition: var(--transition);
      box-shadow: 0 4px 8px rgba(82, 113, 255, 0.15);
    }

    .frame-btn:hover {
      background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(82, 113, 255, 0.25);
      color: white;
    }

    .btn-link {
      color: var(--primary-color);
      text-decoration: underline;
      cursor: pointer;
      padding: 0;
      background: none;
      border: none;
      transition: var(--transition);
      margin-bottom: 16px;
      display: inline-block;
    }

    .btn-link:hover {
      color: var(--secondary-color);
    }

    .g-recaptcha {
      margin-bottom: 20px;
    }

    /* Custom scrollbar */
    .frame-list-scroll::-webkit-scrollbar {
      width: 8px;
    }

    .frame-list-scroll::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .frame-list-scroll::-webkit-scrollbar-thumb {
      background: #c1c9e3;
      border-radius: 10px;
    }

    .frame-list-scroll::-webkit-scrollbar-thumb:hover {
      background: #a5b0d2;
    }

    @media (max-width: 768px) {
      .main-wrapper {
        flex-direction: column;
        align-items: stretch;
      }

      .form-wrapper, .right-frames {
        max-width: 100%;
      }

      .card-header, .card-body {
        padding: 20px;
      }
      
      .right-frames-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
      }
      
      select.form-select {
        /*max-width: 100%;*/
        width: 100%;
      }
    }
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
      background-color: #fefefe;
      margin: 15% auto;
      padding: 20px;
      border: 1px solid #888;
      width: 400px;
      border-radius: 5px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    
    .close {
      color: #aaa;
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
    }
    
    .modal-footer {
      margin-top: 20px;
      text-align: right;
    }
    
    .btn-danger {
      background-color: #e34c4c;
      color: white;
    }
    
    .btn-secondary {
      background-color: #6c757d;
      color: white;
      margin-left: 10px;
    }
    
    .delete-btn {
      background: white !important;
      color: #e34c4c !important;
      border: 1px solid #e34c4c;
      margin-top: 5px;
    }
  </style>
  <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body>
  <div class="main-wrapper">
    <!-- FORM -->
    <div class="form-wrapper">
      <div class="card">
        <div class="card-header">
          <h1><i class="fas fa-crop-alt"></i> Frame Avatar Creator</h1>
        </div>
        <div class="card-body">
          <form id="frameForm" enctype="multipart/form-data" method="POST" action="save_frame.php">
            <label for="title">Title</label>
            <input type="text" class="form-control" name="title" id="title" placeholder="Enter frame title" required>

            <label for="description">Description</label>
            <textarea name="description" id="description" class="form-control" placeholder="Describe your frame" required></textarea>

            <label for="author">Author</label>
            <input type="text" class="form-control" name="author" id="author" placeholder="Your name" required>
            
            <label for="password">Password for delete</label>
            <input type="password" class="form-control" name="password" id="password" placeholder="Password for delete" required>
            <small class="text-muted d-block mb-3">Enter and remember this password. You'll need it to delete this frame later.</small>
            
            <label for="re-password">Confirm Password</label>
            <input type="password" class="form-control" name="re-password" id="re-password" placeholder="Confirm Password" required>

            <label for="frame_image">Frame image (PNG)</label>
            <div class="file-input-wrapper">
              <input type="file" name="frame_image" id="frame_image" accept="image/*" required>
              <div class="file-input-label">
                <span class="file-input-icon"><i class="fas fa-cloud-upload-alt"></i></span>
                <span class="file-input-text">Click or drag image to upload</span>
              </div>
            </div>

            <div class="g-recaptcha" data-sitekey="6LcWqiwrAAAAAMeF4-83LJUfrrlBxRNQ6RMWmgU_"></div>
            <div id="reload-captcha" class="btn-link">
              <i class="fas fa-sync-alt"></i> Reload CAPTCHA
            </div>

            <button type="submit" class="btn btn-primary btn-block">
              <i class="fas fa-palette"></i> Publish Frame
            </button>
            <small class="text-muted d-block mb-3">Publishing makes your frame publicly available for everyone to use and view statistics.</small>
            <a class="btn btn-accent btn-block" href="https://buymeacoffee.com/tunghuynhts" target="_blank">
              <i class="fas fa-coffee"></i> Buy Me a Coffee
            </a>
          </form>
        </div>
      </div>
    </div>

    <!-- FRAME LIST -->
    <?php
    $search = trim($_GET['search'] ?? '');
    $ord = $_GET['order'] ?? 'created';
    $order = in_array($ord, ['created','uses']) ? $ord : 'created';
    $limit  = 10;
    
    // Build WHERE
    $where = '';
    $params = [];
    $types = '';
    if ($search !== '') {
        $where = "WHERE f.title LIKE ? OR f.description LIKE ? OR f.author LIKE ?";
        $like = "%{$search}%";
        $params = [&$like, &$like, &$like];
        $types = 'sss';
    }
    
    // Build ORDER BY
    $orderBy = $order === 'uses'
             ? 'uses DESC'
             : 'f.created_at DESC';
    
    // Main query
    $sql = "
      SELECT
        f.uuid,
        f.title,
        f.description,
        f.author,
        f.created_at,
        f.image,
        COUNT(h.id) AS uses
      FROM avatar_frames AS f
      LEFT JOIN avatar_history AS h
        ON h.uuid = f.uuid
      $where
      GROUP BY f.uuid
      ORDER BY $orderBy
      LIMIT $limit
    ";
    
    require_once('../../connection/connection.php');
    require_once('helper.php');
    // Kiểm tra kết nối
    if ($connect->connect_error) {
        die("Kết nối thất bại: " . $connect->connect_error);
    }
    
    $stmt = $connect->prepare($sql);
    if ($where) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    ?>

    <div class="right-frames">
      <div class="card">
        <div class="card-header">
          <h2><i class="fas fa-list"></i> Top 10 Frames</h2>
        </div>
        <div class="card-body">
          <!-- 1) Header row: Order -->

          <!-- 2) Search row -->
          <form id="frame-search-form" method="get">
            <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search) ?>" placeholder="Search title, description or author">
            <button type="submit" class="btn">
              <i class="fas fa-search"></i>
            </button>
              <select name="order" class="form-select" onchange="this.form.submit()">
              <option value="created" <?php if($order==='created') echo 'selected' ?>>
                <i class="fas fa-clock"></i> Newest First
              </option>
              <option value="uses" <?php if($order==='uses') echo 'selected' ?>>
                <i class="fas fa-fire"></i> Most Popular
              </option>
            </select>
          </form>

          <!-- 3) Frame list -->
          <div class="frame-list-scroll">
            <?php while ($item = $result->fetch_assoc()):
              $ts = $item['created_at'];
            ?>
              <div class="frame-item">
                <img src="<?php echo htmlspecialchars($item['image']); ?>" class="frame-thumb" alt="<?php echo htmlspecialchars($item['title']); ?>">
                <div class="frame-info">
                  <div class="frame-title">
                    <?php echo htmlspecialchars($item['title']); ?>
                  </div>
                  <div class="frame-author">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($item['author']); ?>
                  </div>
                  <div class="frame-meta">
                    <?php if ($ts): ?>
                      <span class="frame-date">
                        <i class="far fa-calendar-alt"></i> <?php echo date('d/m/Y', $ts); ?>
                      </span>
                    <?php endif; ?>
                    <span class="frame-date">
                      <i class="fas fa-download"></i> <?php echo $item['uses']; ?>
                    </span>
                    <a href="/avatar/frames/<?php echo htmlspecialchars($item['uuid']); ?>/statistic" style="text-decoration: none">
                    <i class="fa-solid fa-chart-simple"></i> Statistic
                  </a>
                  </div>
                </div>
                <div class="frame-action">
                  <a href="/avatar/frames/<?php echo htmlspecialchars($item['uuid']); ?>" class="frame-btn">
                    <i class="fas fa-magic"></i> Use
                  </a>
                  <a href="#" class="frame-btn delete-btn" data-uuid="<?php echo htmlspecialchars($item['uuid']); ?>">
                      <i class="fas fa-trash"></i> Delete
                    </a>
                </div>
              </div>
            <?php endwhile; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
<!-- HTML cho modal xác nhận xóa -->
<div id="deleteModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h2>Delete Frame</h2>
    <p>Please enter your delete password to confirm:</p>
    <div class="form-group">
      <input type="password" id="deletePassword" class="form-control" placeholder="Enter delete password">
    </div>
    <div class="modal-footer">
      <button id="confirmDelete" class="btn btn-danger">Delete</button>
      <button id="cancelDelete" class="btn btn-secondary">Cancel</button>
    </div>
  </div>
</div>
  <script>
    document.getElementById('reload-captcha').addEventListener('click', () => {
      if (window.grecaptcha) {
        grecaptcha.reset();
      }
    });

// Lấy tham chiếu đến modal và các nút điều khiển
  const modal = document.getElementById('deleteModal');
  const deleteButtons = document.querySelectorAll('.delete-btn');
  const closeBtn = document.querySelector('.close');
  const cancelBtn = document.getElementById('cancelDelete');
  const confirmBtn = document.getElementById('confirmDelete');
  const passwordInput = document.getElementById('deletePassword');
  
  let currentUuid = null;

  // Thêm sự kiện click cho các nút xóa
  deleteButtons.forEach(button => {
    button.addEventListener('click', function() {
      currentUuid = this.getAttribute('data-uuid');
      modal.style.display = 'block';
      passwordInput.value = '';
    });
  });

  // Đóng modal khi nhấn nút X hoặc Cancel
  closeBtn.addEventListener('click', () => modal.style.display = 'none');
  cancelBtn.addEventListener('click', () => modal.style.display = 'none');
  
  // Đóng modal khi nhấn ra ngoài modal
  window.addEventListener('click', (event) => {
    if (event.target === modal) {
      modal.style.display = 'none';
    }
  });

  // Xử lý khi nhấn nút xác nhận xóa
  confirmBtn.addEventListener('click', function() {
    const password = passwordInput.value.trim();
    
    if (!password) {
      showToast('Please enter your delete password', '#e34c4c');
      return;
    }
    
    // Gọi API xóa frame
    fetch('delete.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        uuid: currentUuid,
        password: password
      })
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showToast('Frame deleted successfully', '#4CAF50');
        modal.style.display = 'none';
        
        // Tìm và xóa frame khỏi DOM sau 1 giây
        setTimeout(() => {
          const frameToRemove = document.querySelector(`.delete-btn[data-uuid="${currentUuid}"]`).closest('.frame-item');
          if (frameToRemove) {
            frameToRemove.style.opacity = '0';
            setTimeout(() => frameToRemove.remove(), 300);
          }
        }, 1000);
      } else {
        showToast(data.message || 'Failed to delete frame', '#e34c4c');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      showToast('An error occurred while deleting the frame', '#e34c4c');
    });
  });

    // File input preview
    document.getElementById('frame_image').addEventListener('change', function(e) {
      const fileName = e.target.files[0]?.name || 'No file selected';
      const fileLabel = document.querySelector('.file-input-text');
      fileLabel.textContent = fileName;
    });

    const form = document.getElementById('frameForm');
    form.addEventListener('submit', e => {
      e.preventDefault();
      // reset validation UI
      form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        const password = document.getElementById('password').value;
      const rePassword = document.getElementById('re-password').value;
      
      if (password !== rePassword) {
        document.getElementById('password').classList.add('is-invalid');
        document.getElementById('re-password').classList.add('is-invalid');
        showToast('Passwords do not match!', '#e34c4c');
        return;
      }
      
      showToast('Processing...', '#5271ff');
      const data = new FormData(form);
      fetch('save_frame.php', {
        method: 'POST',
        body: data
      })
      .then(r => r.json())
      .then(json => {
        if (!json.success) {
          // Show field errors
          for (let [field, msg] of Object.entries(json.errors)) {
            const input = form.querySelector(`[name="${field}"]`);
            if (input) {
              input.classList.add('is-invalid');
            }
            showToast(msg, '#e34c4c');
          }
        } else {
          window.location.href = json.uuid;
        }
      })
      .catch(err => {
        console.error(err);
        showToast('An unknown error occurred, please try again later.', '#e34c4c');
      });
    });

    function showToast(message, color) {
      Toastify({
        text: message,
        duration: 3000,
        newWindow: true,
        close: true,
        gravity: "bottom",
        position: "center",
        stopOnFocus: true,
        style: {
          background: color,
        }
      }).showToast();
    }
  </script>
</body>
</html>