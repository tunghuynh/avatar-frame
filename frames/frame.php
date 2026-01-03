<?php

$uuid = $_GET["uuid"] ?? "";

// $dataFile = "data/frames.json";

// if (!preg_match('/^[a-f0-9]{32}$/', $uuid) || !file_exists($dataFile)) {
//     http_response_code(404);
//     echo "Không tìm thấy khung avatar.";
//     exit();
// }

// $frames = json_decode(file_get_contents($dataFile), true);
// $frame = $frames[$uuid] ?? null;

require_once('../../connection/connection.php');

if ($connect->connect_error) {
    die("Kết nối thất bại: " . $connect->connect_error);
}


$stmt = $connect->prepare("
    SELECT title, description, author, image
    FROM avatar_frames
    WHERE uuid = ?
    LIMIT 1
");
$stmt->bind_param('s', $uuid);
$stmt->execute();
$result = $stmt->get_result();
$frame  = $result->fetch_assoc();
$stmt->close();
$connect->close();

// 4. Kiểm tra tồn tại và file ảnh
if (!$frame || !file_exists($frame["image"])) {
    http_response_code(404);
    echo "Khung không tồn tại.";
    // exit();
}

// Load thông tin
$title = htmlspecialchars($frame["title"]);
$description = htmlspecialchars($frame["description"]);
$author = htmlspecialchars($frame["author"] ?? "");
$frameImagePath = $frame["image"];
?>
<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title> <?php echo $title; ?> </title>
    <!-- Design System (Phase 1 & 2) -->
    <link rel="stylesheet" href="../public/assets/css/design-tokens.css">
    <link rel="stylesheet" href="../public/assets/css/utilities.css">
    <link rel="stylesheet" href="../public/assets/css/animations.css">
    <link rel="stylesheet" href="../public/assets/css/components.css">
    <link rel="stylesheet" href="../public/assets/css/frame-editor.css">
    <link rel="stylesheet" href="../public/assets/css/mobile-components.css">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
    <!-- Coloris CSS & JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/mdbassit/Coloris@latest/dist/coloris.min.css" />
    <script src="https://cdn.jsdelivr.net/gh/mdbassit/Coloris@latest/dist/coloris.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@300;400;500;600;700&family=Lora:ital,wght@0,400;0,700;1,400;1,700&family=Merriweather:wght@300;400;700&family=Open+Sans:wght@300;400;600;700&family=Raleway:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,700;1,400;1,700&family=Source+Sans+Pro:wght@300;400;600;700&family=Nunito:wght@300;400;600;700&family=Oswald:wght@300;400;500;600;700&family=Great+Vibes&family=Pacifico&family=Allura&family=Satisfy&family=Alex+Brush&family=Dancing+Script&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="main.css">
  </head>
  <body>
  <div class="wrapper" id="wrapper">
    <div class="page-header animate-in">
      <h1><?php echo $title; ?></h1>
      <h3><?php echo $description; ?></h3>
      <p>👤 <strong><?php echo $author; ?></strong></p>
    </div>
    <div class="canvas-container animate-in" id="canvas-container">
      <!-- Loading Skeleton -->
      <div class="canvas-skeleton active" id="canvas-skeleton">
        <div class="skeleton-header"></div>
        <div class="skeleton-body"></div>
        <div class="skeleton-footer"></div>
      </div>
      <canvas id="canvas"></canvas>
    </div>
    <div class="controls animate-in" id="controls">
      <div class="controls-title">Image</div>
      <div class="slider-container">
        <button id="btn-flip-horizontal">
          <i class="fa-solid fa-arrows-left-right icon"></i> Flip
        </button>
        <label for="rotateSlider">Rotate:</label>
        <input id="rotateSlider" type="range" min="0" max="360" value="0" />
        <span id="rotateValue">0°</span>
      </div>
      <div class="control-row-image">
        <button id="btn-add-text">
          <i class="fa-solid fa-font icon"></i>Text
        </button>
        <button id="btn-upload">
          <i class="fa-solid fa-image icon"></i>Upload Image
        </button>
        <button id="btn-download">
          <i class="fa-solid fa-download icon"></i>Download Avatar
        </button>
        <input type="file" id="fileInput" accept="image/*" style="display: none;">
      </div>
    </div>
    <div class="controls hide animate-in" id="text-properties">
      <div class="text-props-title">Text</div>
      <ul class="nav nav-tabs mb-3" id="textTab" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="tab-format" data-bs-toggle="tab" data-bs-target="#panel-format" type="button" role="tab">
            <i class="fa-solid fa-font"></i> Format
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-colors" data-bs-toggle="tab" data-bs-target="#panel-colors" type="button" role="tab">
            <i class="fa-solid fa-palette"></i> Colors
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="tab-shadow" data-bs-toggle="tab" data-bs-target="#panel-shadow" type="button" role="tab">
            <i class="fa-solid fa-droplet"></i> Shadow
          </button>
        </li>
      </ul>
      <div class="tab-content">
        <div class="tab-pane fade show active" id="panel-format" role="tabpanel">
          <div class="property-group">
            <div class="control-row">
              <button class="btn btn-sm btn-light btn-bold">
                <i class="fa-solid fa-bold"></i>
              </button>
              <button class="btn btn-sm btn-light btn-italic">
                <i class="fa-solid fa-italic"></i>
              </button>
              <button class="btn btn-sm btn-light btn-underline">
                <i class="fa-solid fa-underline"></i>
              </button>
              <button class="btn btn-sm btn-light btn-align-left">
                <i class="fa-solid fa-align-left"></i>
              </button>
              <button class="btn btn-sm btn-light btn-align-center">
                <i class="fa-solid fa-align-center"></i>
              </button>
              <button class="btn btn-sm btn-light btn-align-right">
                <i class="fa-solid fa-align-right"></i>
              </button>
              <button class="btn btn-sm btn-light btn-align-justify">
                <i class="fa-solid fa-align-justify"></i>
              </button>
              <div>
                <select id="font-family" class="form-select">
                  <option value="Poppins">Times New Roman</option>
                  <option value="Poppins">Poppins</option>
                  <option value="Montserrat">Montserrat</option>
                  <option value="Lora">Lora</option>
                  <option value="Merriweather">Merriweather</option>
                  <option value="Playfair Display">Playfair Display</option>
                  <option value="Raleway">Raleway</option>
                  <option value="Open Sans">Open Sans</option>
                  <option value="Source Sans Pro">Source Sans Pro</option>
                  <option value="Nunito">Nunito</option>
                  <option value="Oswald">Oswald</option>
                  <option value="Dancing Script">Dancing Script</option>
                  <option value="Great Vibes">Great Vibes</option>
                  <option value="Pacifico">Pacifico</option>
                  <option value="Allura">Allura</option>
                  <option value="Satisfy">Satisfy</option>
                  <option value="Alex Brush">Alex Brush</option>
                </select>
              </div>
              <div>
                <input id="font-size-input" type="number" class="form-control" min="10" max="200" value="40" />
              </div>
            </div>
          </div>
        </div>
        <div class="tab-pane fade" id="panel-colors" role="tabpanel">
          <div class="property-group">
            <div class="control-row">
              <div class="property-item">
                <label>Text:</label>
                <input type="text" class="coloris text-color-input" readonly value="#000000" />
              </div>
              <div class="property-item">
                <label>Background:</label>
                <input type="text" class="coloris background-color-input" readonly value="#ffffff00" />
              </div>
          </div>
              <div class="property-item">
                <label style="margin-right: 5px;">Border color:</label>
                <input type="text" class="coloris stroke-color-input" readonly value="#000000" />
                </div>
              <div class="property-item">
                <label style="margin-right: 5px;">Border size:</label>
                <input id="stroke-size-input" type="range" min="0" max="20" step="0.5" value="1" />
              </div>
          </div>
        </div>
        <div class="tab-pane fade" id="panel-shadow" role="tabpanel">
          <div class="property-group">
            <div class="property-item">
                <label>Color:</label>
                <input type="text" class="coloris shadow-color-input" readonly value="#000000" />
            </div>
            <div class="property-item">
              <label>Overlay:</label>
              <input id="shadow-blur-size-input" type="range" min="0" max="60" step="1" value="0" />
            </div>
            <div class="property-item">
              <label>SpaceX:</label>
              <input id="shadow-distance-size-input" type="range" min="-100" max="100" step="1" value="0" />
            </div>
            <div class="property-item">
              <label>SpaceY:</label>
              <input id="shadow-perspective-size-input" type="range" min="-100" max="100" step="1" value="0" />
            </div>
          </div>
        </div>
        <div class="tab-pane fade" id="panel-border" role="tabpanel">
          <div class="property-group">…</div>
        </div>
        <div class="tab-pane fade" id="panel-curve" role="tabpanel">
          <div class="property-group">
            <div class="control-row">
              <button class="btn btn-sm btn-light btn-curve-none">
                <i class="fa-solid fa-text-width"></i> Không
              </button>
              <button class="btn btn-sm btn-light btn-curve-up">
                <i class="fa-solid fa-up-long"></i> Lên
              </button>
              <button class="btn btn-sm btn-light btn-curve-down">
                <i class="fa-solid fa-down-long"></i> Xuống
              </button>
            </div>
            <div style="margin-top: 10px;">
              <input id="curve-angle-input" type="range" min="0" max="2048" step="1" value="0" />
            </div>
          </div>
        </div>
      </div>
    </div>
    <div id="result"></div>
    <div id="instruction"></div>
    <div class="instructions-block animate-in">
      <h3>Hướng dẫn sử dụng</h3>
      <ul>
        <li><strong>Tải ảnh lên:</strong> Nhấn nút "Upload Image" để tải ảnh của bạn lên</li>
        <li><strong>Di chuyển ảnh:</strong> Kéo thả để điều chỉnh vị trí ảnh trong khung</li>
        <li><strong>Phóng to/thu nhỏ:</strong> Cuộn chuột hoặc chạm hai ngón tay trên thiết bị di động</li>
        <li><strong>Xoay ảnh:</strong> Sử dụng thanh trượt để xoay ảnh theo ý muốn</li>
        <li><strong>Thêm văn bản:</strong> Nhấn nút "Text" để bổ sung và tùy chỉnh văn bản</li>
        <li><strong>Lưu avatar:</strong> Khi hài lòng với thiết kế, nhấn "Download Avatar" để lưu lại</li>
      </ul>
      <div style="text-align: center; margin-top: 25px;">
        <p>Bạn muốn tạo khung avatar mới cho riêng mình? 😊</p>
        <a href="create" style="text-decoration: none; text-align: -webkit-center;">
          <button class="create-btn">
            <i class="fa-solid fa-plus" style="margin-right: 8px;"></i> Tạo khung avatar
          </button>
        </a>
      </div>
    </div>
  </div>

  <!-- Mobile FAB (Floating Action Button) -->
  <button class="fab" id="fab-tools" aria-label="Open Tools">
    <i class="fa-solid fa-tools"></i>
  </button>

  <!-- Backdrop Overlay -->
  <div class="backdrop" id="backdrop"></div>

  <!-- Mobile Bottom Sheet -->
  <div class="bottom-sheet" id="tool-sheet">
    <div class="bottom-sheet-header">
      <div class="bottom-sheet-handle"></div>
      <h3>Tools & Properties</h3>
    </div>
    <div class="bottom-sheet-content">
      <!-- Tool Buttons -->
      <div class="control-row mb-4">
        <button id="btn-add-text-mobile" class="btn btn-primary">
          <i class="fa-solid fa-font"></i> Add Text
        </button>
        <button id="btn-upload-mobile" class="btn btn-secondary">
          <i class="fa-solid fa-image"></i> Upload
        </button>
      </div>
      <div class="control-row mb-4">
        <button id="btn-flip-mobile" class="btn btn-primary">
          <i class="fa-solid fa-arrows-left-right"></i> Flip
        </button>
        <button id="btn-download-mobile" class="btn btn-success">
          <i class="fa-solid fa-download"></i> Download
        </button>
      </div>
      <!-- Rotation Slider -->
      <div class="property-item mb-4">
        <label>Rotate:</label>
        <input id="rotateSlider-mobile" type="range" min="0" max="360" value="0" />
        <span id="rotateValue-mobile">0°</span>
      </div>
    </div>
  </div>

  <footer>
    <div class="footer">© 2025 Tùng Huynh Avatar</div>
  </footer>
    <script>
      const resultDiv = document.getElementById('result');
      const instructionDiv = document.getElementById('instruction');
      // Canvas loading skeleton management
      const canvasSkeleton = document.getElementById('canvas-skeleton');
      function hideCanvasSkeleton() {
        if (canvasSkeleton) {
          setTimeout(() => {
            canvasSkeleton.classList.remove('active');
          }, 500);
        }
      }

      // 1. Khởi tạo canvas
      const canvas = new fabric.Canvas('canvas', {
        preserveObjectStacking: true
      });
      
      // Giữ canvas gốc ở kích thước 1080x1080 để đảm bảo chất lượng
      const CANVAS_ORIGINAL_SIZE = 1080;
      canvas.setDimensions({
        width: CANVAS_ORIGINAL_SIZE,
        height: CANVAS_ORIGINAL_SIZE
      });
      
      // Scale canvas để fit container nhưng giữ nguyên kích thước gốc
      function resizeCanvas() {
        const container = document.getElementById('wrapper');
        const containerWidth = container.clientWidth - 40; // Trừ padding
        const scale = Math.min(containerWidth / CANVAS_ORIGINAL_SIZE, 1); // Không scale lớn hơn gốc
        
        // Đảm bảo scale tối thiểu để mobile vẫn nhìn thấy rõ
        const minScale = Math.max(scale, 0.3);
        
        const canvasContainer = document.getElementById('canvas-container');
        canvasContainer.style.width = (CANVAS_ORIGINAL_SIZE * minScale) + 'px';
        canvasContainer.style.height = (CANVAS_ORIGINAL_SIZE * minScale) + 'px';
        
        // Scale canvas element để fit container
        canvas.setZoom(minScale);
        canvas.setDimensions({
          width: CANVAS_ORIGINAL_SIZE * minScale,
          height: CANVAS_ORIGINAL_SIZE * minScale
        });
        canvas.renderAll();
      }
      
      // Gọi resize khi load và khi resize window
      resizeCanvas();
      window.addEventListener('resize', resizeCanvas);
      let frameImageObj, userImageObj;
      let currentCurveMode = 'none'; // 'up' | 'down' | 'none'
      let currentCurveAngle = 0;
      // 2. Load overlay frame
      fabric.Image.fromURL('<?php echo $frameImagePath; ?>', img => {
        img.selectable = false;
        img.evented = false;
        img.set({
          left: CANVAS_ORIGINAL_SIZE / 2,
          top: CANVAS_ORIGINAL_SIZE / 2,
          originX: 'center',
          originY: 'center'
        });
        img.scaleToWidth(CANVAS_ORIGINAL_SIZE);
        img.scaleToHeight(CANVAS_ORIGINAL_SIZE);
        frameImageObj = img;
        canvas.add(frameImageObj);
        canvas.sendToBack(frameImageObj);

        // Hide skeleton after frame loads
        hideCanvasSkeleton();
      });
      // 3. Upload ảnh người dùng
      const fileInput = document.getElementById('fileInput');
      document.getElementById('btn-upload').onclick = () => fileInput.click();
      fileInput.onchange = e => {
        const f = e.target.files[0];
        if (!f) return;
        const reader = new FileReader();
        reader.onload = r => {
          fabric.Image.fromURL(r.target.result, img => {
            if (userImageObj) canvas.remove(userImageObj);
            img.set({
              selectable: true,
              left: CANVAS_ORIGINAL_SIZE / 2,
              top: CANVAS_ORIGINAL_SIZE / 2,
              originX: 'center',
              originY: 'center'
            });
            userImageObj = img;
            canvas.add(userImageObj);
            canvas.moveTo(userImageObj, canvas.getObjects().indexOf(frameImageObj));
            canvas.setActiveObject(userImageObj);
          });
        };
        reader.readAsDataURL(f);
      };
      const frameUUID = '<?php echo $uuid; ?>';
      // 4. Download avatar
      document.getElementById('btn-download').onclick = () => {
        // Tạm thời reset zoom để lấy ảnh gốc chất lượng cao
        const currentZoom = canvas.getZoom();
        canvas.setZoom(1);
        canvas.setDimensions({
          width: CANVAS_ORIGINAL_SIZE,
          height: CANVAS_ORIGINAL_SIZE
        });
        canvas.renderAll();
        
        // Tạo ảnh với chất lượng gốc
        const dataUrl = canvas.toDataURL('image/png', 1.0);
        
        // Khôi phục zoom và kích thước hiển thị
        canvas.setZoom(currentZoom);
        resizeCanvas();
        
        // Hiển thị ảnh kết quả ngay dưới
        resultDiv.innerHTML = `
									<img src="${dataUrl}" alt="Avatar">`;
        instructionDiv.innerHTML = "📱 Press and hold (or right-click and Save as) the image above to save it to your Photo Album.";
        // Scroll xuống kết quả cho dễ thấy
        resultDiv.scrollIntoView({
          behavior: 'smooth'
        });
        
        //History
        (async () => {
            let payload = {
              uuid:       frameUUID,
              timestamp:  new Date().toISOString(),
              userAgent:  navigator.userAgent
            };
        
            // thử lấy geo nếu được permission
            if (navigator.geolocation) {
              navigator.geolocation.getCurrentPosition(pos => {
                payload.lat = pos.coords.latitude;
                payload.lng = pos.coords.longitude;
                sendHistory(payload);
              }, err => {
                console.log('Geolocation error:', err);
                sendHistory(payload);
              });
            } else {
              sendHistory(payload);
            }
        
            function sendHistory(data) {
              fetch('/avatar/frames/save_history.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
              })
              .then(res => {
                if (!res.ok) console.log('History save failed:', res.status);
              })
              .catch(err => console.log('History fetch error:', err));
            }
          })();
      };
      // 5. Lật ảnh
      document.getElementById('btn-flip-horizontal').onclick = () => {
        if (userImageObj) {
          userImageObj.toggle('flipX');
          canvas.renderAll();
        }
      };
      //   document.getElementById('btn-flip-vertical').onclick = () => {
      //     if (userImageObj) { userImageObj.toggle('flipY'); canvas.renderAll(); }
      //   };
      // 6. Xoay ảnh
      document.getElementById('rotateSlider').oninput = e => {
        if (userImageObj) {
          const angle = +e.target.value;
          userImageObj.rotate(angle);
          canvas.renderAll();
          document.getElementById('rotateValue').textContent = angle + '°';
        }
      };
      // 7. Thêm Text
      document.getElementById('btn-add-text').onclick = () => {
        const txt = new fabric.Textbox('Your text here', {
          left: CANVAS_ORIGINAL_SIZE / 2,
          top: CANVAS_ORIGINAL_SIZE / 2,
          originX: 'center',
          originY: 'center',
          fontSize: 40,
          fill: '#000000'
        });
        canvas.add(txt);
        canvas.setActiveObject(txt);
        showTextPanel();
      };
      
      // 1) add this function somewhere after initTextEditor():
function populateTextPanel() {
  const obj = canvas.getActiveObject();
  if (!obj || typeof obj.isType !== 'function' || 
     (!obj.isType('textbox') && !obj.isType('group'))) return;

  // pull style out of a Textbox or from the first letter of a curved Group
  let fontFamily, fontSize, fontStyle, fontWeight, underline, textAlign;
  let fill, backgroundColor, stroke, strokeWidth, shadow;
  let curveMode = 'none', curveAngle = 0;

  if (obj.isType('textbox')) {
    fontFamily       = obj.fontFamily;
    fontSize         = obj.fontSize;
    fontStyle        = obj.fontStyle;
    fontWeight       = obj.fontWeight;
    underline        = obj.underline;
    textAlign        = obj.textAlign;
    fill             = obj.fill;
    backgroundColor  = obj.backgroundColor;
    stroke           = obj.stroke;
    strokeWidth      = obj.strokeWidth;
    shadow           = obj.shadow || {};
    if (!fontFamily) {
        const ffSelect = document.getElementById('font-family');
        fontFamily = ffSelect.options[0].value  || 'Poppins';
      }
  } else {
    // group from a previous curve
    const letter = obj.getObjects()[0];
    fontFamily       = letter.fontFamily;
    fontSize         = letter.fontSize;
    // these won’t apply to curved text
    fontStyle  = 'normal'; 
    fontWeight = 'normal';
    underline  = false;
    textAlign  = 'center';
    fill             = letter.fill;
    backgroundColor  = letter.backgroundColor;
    stroke           = letter.stroke;
    strokeWidth      = letter.strokeWidth;
    shadow           = letter.shadow || {};
    // remember your globals
    curveMode   = currentCurveMode;
    curveAngle  = currentCurveAngle;
  }

  // 2) write them back into your controls
  document.getElementById('font-family').value         = fontFamily;
  document.getElementById('font-size-input').value     = fontSize;

  // bold/italic/underline buttons
  document.querySelector('.btn-bold').classList.toggle('active',    fontWeight === 'bold');
  document.querySelector('.btn-italic').classList.toggle('active',  fontStyle  === 'italic');
  document.querySelector('.btn-underline').classList.toggle('active', underline === true);

  // alignment
  ['left','center','right','justify'].forEach(a => {
    document.querySelector(`.btn-align-${a}`)
      .classList.toggle('active', textAlign === a);
  });

  // colors & stroke
  document.querySelector('.text-color-input').value        = fill  || '#000000';
  document.querySelector('.background-color-input').value  = backgroundColor  || '#0000000';
  document.querySelector('.stroke-color-input').value      = stroke  || '#000000';
  document.getElementById('stroke-size-input').value      = strokeWidth;

  // shadow
  document.querySelector('.shadow-color-input').value      = shadow.color || '#000000';
  document.getElementById('shadow-blur-size-input').value   = shadow.blur   || 0;
  document.getElementById('shadow-distance-size-input').value = shadow.offsetX || 0;
  document.getElementById('shadow-perspective-size-input').value = shadow.offsetY || 0;

  // curve buttons + slider
  document.querySelector('.btn-curve-up').classList.toggle(   'active', curveMode === 'up');
  document.querySelector('.btn-curve-down').classList.toggle( 'active', curveMode === 'down');
  document.querySelector('.btn-curve-none').classList.toggle( 'active', curveMode === 'none');
  document.getElementById('curve-angle-input').value        = curveAngle;
  
  document.querySelectorAll('.clr-field').forEach(div => {
    const inp = div.querySelector('input.coloris');
    if (inp.classList.contains('text-color-input')) {
      div.style.color = fill  || '#000000';
    }
    if (inp.classList.contains('background-color-input')) {
      div.style.color = backgroundColor  || '#0000000';
    }
    if (inp.classList.contains('stroke-color-input')) {
      div.style.color = stroke  || '#000000';
    }
    if (inp.classList.contains('shadow-color-input')) {
      div.style.color = shadow.color  || '#000000';
    }
  });
}

      // 8. Show / hide panel khi chọn text
      canvas.on('selection:created', opt => {
        // với multi-select, opt.selected là mảng; với single, opt.target là object
        const obj = (opt.selected && opt.selected[0]) || opt.target;
        if (obj && typeof obj.isType === 'function' && obj.isType('textbox')) {
          showTextPanel();
          populateTextPanel();
        } else {
          hideTextPanel();
        }
      });
      canvas.on('selection:updated', opt => {
        const obj = (opt.selected && opt.selected[0]) || opt.target;
        if (obj && typeof obj.isType === 'function' && obj.isType('textbox')) {
          showTextPanel();
          populateTextPanel();
        } else {
          hideTextPanel();
        }
      });
      canvas.on('selection:cleared', hideTextPanel);
      canvas.on('mouse:wheel', function(opt) {
        const e = opt.e;
        if (!userImageObj) return;
        let delta = e.deltaY < 0 ? 0.05 : -0.05;
        let newScale = userImageObj.scaleX + delta;
        newScale = Math.min(Math.max(newScale, 0.1), 3); // giới hạn 0.5x–3x
        userImageObj.scale(newScale);
        userImageObj.setCoords();
        canvas.renderAll();
        e.preventDefault();
        e.stopPropagation();
      });
      // biến lưu lần đo trước để tính delta
      let lastDist = null;
      // helper tính khoảng cách Euclid giữa 2 touch points
      function getDistance(touches) {
        const [a, b] = touches;
        return Math.hypot(a.pageX - b.pageX, a.pageY - b.pageY);
      }
      // 1) Bắt touchmove trực tiếp trên canvas element
      canvas.upperCanvasEl.addEventListener('touchmove', function(e) {
        if (e.touches.length === 2 && userImageObj) {
          e.preventDefault(); // ngăn scroll trang
          const dist = getDistance(e.touches);
          if (lastDist) {
            // tỉ lệ thay đổi so với lần trước
            let delta = dist / lastDist;
            // scale đối tượng
            let newScale = userImageObj.scaleX * delta;
            newScale = Math.min(Math.max(newScale, 0.1), 3); // giới hạn
            userImageObj.scale(newScale);
            userImageObj.setCoords();
            canvas.renderAll();
          }
          lastDist = dist;
        }
      }, {
        passive: false
      });
      // 2) Reset lastDist khi ngón nhấc lên
      canvas.upperCanvasEl.addEventListener('touchend', function(e) {
        if (e.touches.length < 2) {
          lastDist = null;
        }
      });
      // 3) Ngăn canvas scroll khi drag 1 ngón trên mobile
      canvas.on('touch:drag', function(opt) {
        if (opt.e.touches && opt.e.touches.length === 1) {
          opt.e.preventDefault();
        }
      });
      
      // 4) Cải thiện touch interaction trên mobile
      canvas.on('touch:gesture', function(opt) {
        opt.e.preventDefault();
        if (userImageObj) {
          const scale = opt.e.scale;
          let newScale = userImageObj.scaleX * scale;
          newScale = Math.min(Math.max(newScale, 0.1), 3);
          userImageObj.scale(newScale);
          userImageObj.setCoords();
          canvas.renderAll();
        }
      });

      function showTextPanel() {
        document.getElementById('text-properties').classList.remove('hide');
        document.getElementById('controls').classList.add('hide');
      }

      function hideTextPanel() {
        document.getElementById('text-properties').classList.add('hide');
        document.getElementById('controls').classList.remove('hide');
      }
      // 9. Xóa hoặc bỏ chọn
      function clearSelectObject() {
        canvas.discardActiveObject();
        hideTextPanel();
        canvas.renderAll();
      }

      function deleteObject() {
        const obj = canvas.getActiveObject();
        if (obj && obj !== frameImageObj) {
          canvas.remove(obj);
          hideTextPanel();
        }
      }
      // 10. Di chuyển text: center / lock x / lock y
      function changeObjectPosition(mode) {
        const obj = canvas.getActiveObject();
        if (!obj) return;
        if (mode === 'center') {
          obj.set({
            left: canvas.width / 2,
            top: canvas.height / 2
          });
        } else if (mode === 'x') {
          obj.set({
            left: canvas.width / 2
          });
        } else if (mode === 'y') {
          obj.set({
            top: canvas.height / 2
          });
        }
        obj.setCoords();
        canvas.renderAll();
      }
      // 11. Khởi tạo Coloris và text-controls
      document.addEventListener('DOMContentLoaded', () => {
        // a) Color picker
        if (typeof Coloris !== 'undefined') {
          Coloris({
            theme: 'large',
            el: '.coloris',
            focusInput: false
          });
        } else {
          console.warn('Coloris không nạp được.');
        }
        // b) Text editor
        initTextEditor();
      });

      function initTextEditor() {
        // Font family
        document.getElementById('font-family').onchange = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.fontFamily = e.target.value;
            canvas.renderAll();
          }
        };
        // Font size
        document.getElementById('font-size-input').oninput = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.fontSize = +e.target.value;
            canvas.renderAll();
          }
        };
        // Bold / Italic / Underline
        document.querySelector('.btn-bold').onclick = () => toggleStyle('fontWeight', 'bold');
        document.querySelector('.btn-italic').onclick = () => toggleStyle('fontStyle', 'italic');
        document.querySelector('.btn-underline').onclick = () => toggleStyle('underline', true);

        function toggleStyle(prop, val) {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            const cur = obj.get(prop);
            obj.set(prop, cur === val ? (prop === 'underline' ? false : 'normal') : val);
            canvas.renderAll();
          }
        }
        // Text align
        document.querySelector('.btn-align-left').onclick = () => setAlign('left');
        document.querySelector('.btn-align-center').onclick = () => setAlign('center');
        document.querySelector('.btn-align-right').onclick = () => setAlign('right');
        document.querySelector('.btn-align-justify').onclick = () => setAlign('justify');

        function setAlign(val) {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.textAlign = val;
            canvas.renderAll();
          }
        }
        // Position buttons
        // document.querySelector('.btn-pos-center').onclick = () => changeObjectPosition('center');
        // document.querySelector('.btn-pos-x').onclick      = () => changeObjectPosition('x');
        // document.querySelector('.btn-pos-y').onclick      = () => changeObjectPosition('y');
        // Text color
        document.querySelector('.text-color-input').onchange = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.set('fill', e.target.value);
            canvas.renderAll();
          }
        };
        // Background color
        document.querySelector('.background-color-input').onchange = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.set('backgroundColor', e.target.value);
            canvas.renderAll();
          }
        };
        // Stroke (viền)
        document.querySelector('.stroke-color-input').onchange = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.set('stroke', e.target.value);
            canvas.renderAll();
          }
        };
        document.getElementById('stroke-size-input').oninput = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            obj.set('strokeWidth', +e.target.value);
            canvas.renderAll();
          }
        };
        // Shadow (bóng)
        document.querySelector('.shadow-color-input').onchange = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            const sh = obj.shadow || new fabric.Shadow();
            sh.color = e.target.value;
            obj.set('shadow', sh);
            canvas.renderAll();
          }
        };
        document.getElementById('shadow-blur-size-input').oninput = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            const sh = obj.shadow || new fabric.Shadow();
            sh.blur = +e.target.value;
            obj.set('shadow', sh);
            canvas.renderAll();
          }
        };
        document.getElementById('shadow-distance-size-input').oninput = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            const sh = obj.shadow || new fabric.Shadow();
            sh.offsetX =  +e.target.value;
            obj.set('shadow', sh);
            canvas.renderAll();
          }
        };
        document.getElementById('shadow-perspective-size-input').oninput = e => {
          const obj = canvas.getActiveObject();
          if (obj && obj.isType('textbox')) {
            const sh = obj.shadow || new fabric.Shadow();
            sh.offsetY = +e.target.value;
            obj.set('shadow', sh);
            canvas.renderAll();
          }
        };
        // Curve (uốn cong)
        // 2) Binding nút + slider
        document.querySelector('.btn-curve-up').onclick = () => {
          currentCurveMode = 'up';
          applyCurve();
        };
        document.querySelector('.btn-curve-down').onclick = () => {
          currentCurveMode = 'down';
          applyCurve();
        };
        document.querySelector('.btn-curve-none').onclick = () => {
          currentCurveMode = 'none';
          applyCurve();
        };
        document.getElementById('curve-angle-input').oninput = e => {
          currentCurveAngle = parseInt(e.target.value, 10);
          applyCurve();
        };
        document.fonts.ready.then(() => {
          // lúc này tất cả @font-face đã load xong
          console.log('All fonts are loaded');
          // (nếu bạn đã tạo trước đó 1 số Text object, bạn có thể repaint lại bằng:)
          canvas.requestRenderAll();
        });

        function applyCurve() {
          const active = canvas.getActiveObject();
          if (!active || typeof active.isType !== 'function') return;
          if (!active.isType('textbox') && !active.isType('group')) return;
          // Lấy text & style cũ
          let text, style;
          if (active.isType('textbox')) {
            text = active.text;
            style = {
              fontSize: active.fontSize,
              fontFamily: active.fontFamily,
              fill: active.fill,
              stroke: active.stroke,
              strokeWidth: active.strokeWidth,
              backgroundColor: active.backgroundColor,
              shadow: active.shadow
            };
          } else {
            // nếu là group từ curve trước đó
            const objs = active.getObjects();
            text = objs.map(o => o.text).join('');
            const o0 = objs[0];
            style = {
              fontSize: o0.fontSize,
              fontFamily: o0.fontFamily,
              fill: o0.fill,
              stroke: o0.stroke,
              strokeWidth: o0.strokeWidth,
              backgroundColor: o0.backgroundColor,
              shadow: o0.shadow
            };
          }
          // Xóa object cũ
          canvas.remove(active);
          // Tính angleDeg theo mode + slider
          let angleDeg = 90;
          if (currentCurveMode === 'up') angleDeg = +currentCurveAngle;
          if (currentCurveMode === 'down') angleDeg = -currentCurveAngle;
          // Nếu none → trả Textbox
          if (angleDeg === 0) {
            const tb = new fabric.Textbox(text, {
              left: CANVAS_ORIGINAL_SIZE / 2,
              top: CANVAS_ORIGINAL_SIZE / 2,
              originX: 'center',
              originY: 'center',
              ...style
            });
            canvas.add(tb);
            canvas.setActiveObject(tb);
            return;
          }
          // Tính cung
          const chars = text.split('');
          const N = chars.length;
          const spanRad = Math.abs(angleDeg) * Math.PI / 180;
          const seg = N > 1 ? spanRad / (N - 1) : 0;
          const sign = angleDeg > 0 ? 1 : -1;
          const R = style.fontSize * 3;
          const cx = CANVAS_ORIGINAL_SIZE / 2,
            cy = CANVAS_ORIGINAL_SIZE / 2;
          const startθ = -sign * spanRad / 2;
          // Tạo từng ký tự theo cung, xoay tangent
          const letters = chars.map((ch, i) => {
            const θ = startθ + sign * seg * i;
            const x = cx + R * Math.cos(θ);
            const y = cy + R * Math.sin(θ);
            const baseDeg = θ * 180 / Math.PI;
            // Cong lên: +90°, cong xuống: −90°
            const rotDeg = baseDeg + (sign > 0 ? 90 : -90);
            return new fabric.Text(ch, {
              left: x,
              top: y,
              originX: 'center',
              originY: 'center',
              angle: rotDeg,
              ...style
            });
          });
          // Gom nhóm và add
          const group = new fabric.Group(letters, {
            left: cx,
            top: cy,
            originX: 'center',
            originY: 'center'
          });
          canvas.add(group);
          canvas.setActiveObject(group);
        }
        window.onload = function() {
          // Hiển thị hướng dẫn sử dụng từ đầu
          instructionDiv.innerHTML = "👆 Please upload your image and adjust its position to create your avatar.";
        };
      }

      // Mobile Bottom Sheet Controls
      (function() {
        const bottomSheet = document.getElementById('tool-sheet');
        const fabButton = document.getElementById('fab-tools');
        const backdrop = document.getElementById('backdrop');

        // Toggle bottom sheet
        function toggleBottomSheet() {
          const isOpen = bottomSheet.classList.contains('open');
          if (isOpen) {
            bottomSheet.classList.remove('open');
            backdrop.classList.remove('active');
          } else {
            bottomSheet.classList.add('open');
            backdrop.classList.add('active');
          }
        }

        // Open on FAB click
        fabButton?.addEventListener('click', toggleBottomSheet);

        // Close on backdrop click
        backdrop?.addEventListener('click', toggleBottomSheet);

        // Swipe gesture support
        let touchStartY = 0;
        let touchEndY = 0;
        let isDragging = false;

        bottomSheet.addEventListener('touchstart', e => {
          touchStartY = e.touches[0].clientY;
          isDragging = true;
        });

        bottomSheet.addEventListener('touchmove', e => {
          if (!isDragging) return;
          touchEndY = e.touches[0].clientY;
          const deltaY = touchEndY - touchStartY;

          if (deltaY > 0) {
            e.preventDefault();
            bottomSheet.style.transform = `translateY(${deltaY}px)`;
          }
        });

        bottomSheet.addEventListener('touchend', () => {
          if (!isDragging) return;
          const deltaY = touchEndY - touchStartY;

          if (deltaY > 100) {
            bottomSheet.classList.remove('open');
            backdrop.classList.remove('active');
          }

          bottomSheet.style.transform = '';
          isDragging = false;
        });

        // Mobile button handlers - connect to existing functions
        document.getElementById('btn-add-text-mobile')?.addEventListener('click', () => {
          document.getElementById('btn-add-text')?.click();
          toggleBottomSheet();
        });

        document.getElementById('btn-upload-mobile')?.addEventListener('click', () => {
          document.getElementById('btn-upload')?.click();
          toggleBottomSheet();
        });

        document.getElementById('btn-flip-mobile')?.addEventListener('click', () => {
          document.getElementById('btn-flip-horizontal')?.click();
          toggleBottomSheet();
        });

        document.getElementById('btn-download-mobile')?.addEventListener('click', () => {
          document.getElementById('btn-download')?.click();
          toggleBottomSheet();
        });

        // Sync mobile rotate slider with desktop
        const mobileRotateSlider = document.getElementById('rotateSlider-mobile');
        const mobileRotateValue = document.getElementById('rotateValue-mobile');
        const desktopRotateSlider = document.getElementById('rotateSlider');

        mobileRotateSlider?.addEventListener('input', function() {
          desktopRotateSlider.value = this.value;
          desktopRotateSlider.dispatchEvent(new Event('input'));
          mobileRotateValue.textContent = this.value + '°';
        });

        // Sync desktop to mobile
        desktopRotateSlider?.addEventListener('input', function() {
          if (mobileRotateSlider) {
            mobileRotateSlider.value = this.value;
            mobileRotateValue.textContent = this.value + '°';
          }
        });
      })();
    </script>
  </body>
</html>