  </main>

  <!-- FOOTER (Cinestar Style) -->
  <footer class="cinx-footer" id="footer">
    <div class="cinx-container footer-grid">
      <div class="footer-brand">
        <a href="<?= BASE_URL ?>/home/index" class="cinx-logo">
          <img src="<?= BASE_URL ?>/public/images/logo.png" alt="CineX Cinema" class="cinx-logo-img footer-logo-img">
        </a>
        <p class="footer-tagline">BE HAPPY, BE A STAR — Trải nghiệm điện ảnh đỉnh cao với giá vé ưu đãi cho học sinh, sinh viên &amp; thành viên.</p>
        <div class="footer-cta">
          <a href="<?= BASE_URL ?>/home/index#now-showing" class="btn-cinx-yellow btn-sm">ĐẶT VÉ NGAY</a>
          <a href="<?= BASE_URL ?>/auth/register" class="btn-cinx-outline btn-sm">ĐĂNG KÝ THÀNH VIÊN</a>
        </div>
        <div class="social-links">
          <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
          <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
          <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        </div>
      </div>

      <div class="footer-col">
        <h4>TÀI KHOẢN</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/auth/login">Đăng nhập</a></li>
          <li><a href="<?= BASE_URL ?>/auth/register">Đăng ký thành viên</a></li>
          <li><a href="<?= BASE_URL ?>/auth/profile">Hồ sơ &amp; Lịch sử vé</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#membership">Quyền lợi C-Friend / C-VIP</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>XEM PHIM</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/home/index#now-showing">Phim đang chiếu</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#coming-soon">Phim sắp chiếu</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#promotions">Chương trình khuyến mãi</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#quick-booking">Lịch chiếu theo rạp</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>RẠP CHIẾU PHIM CINEX</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/home/index#quick-booking">CineX Parkcity Hà Nội</a></li>
          <li><span>Tầng 3, TTTM The LINC, KĐT ParkCity Hanoi, 165 Lê Trọng Tấn, Q. Hà Đông, Hà Nội</span></li>
          <li><span>Giờ mở cửa: 08:30 – 23:30 hằng ngày</span></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="cinx-container footer-bottom-inner">
        <p>&copy; <?= date('Y') ?> <strong>CINEX CINEMA</strong> (Database: <code>CineX</code> - PHP MVC). Thiết kế lấy cảm hứng từ Cinestar.</p>
        <p>Hotline hỗ trợ: <strong>1900 0085</strong> &bull; Email: <strong>cskh@cinx.vn</strong></p>
      </div>
    </div>
  </footer>

  <!-- TRAILER MODAL -->
  <div class="cinx-modal" id="trailerModal">
    <div class="modal-backdrop" onclick="closeTrailer()"></div>
    <div class="modal-content">
      <button type="button" class="modal-close" onclick="closeTrailer()">&times;</button>
      <div class="video-wrapper">
        <iframe id="trailerFrame" src="" title="Trailer phim" allowfullscreen allow="autoplay; encrypted-media"></iframe>
      </div>
    </div>
  </div>

  <!-- AI ASSISTANT FLOATING BUTTON & CHAT WIDGET -->
  <button type="button" class="ai-fab" id="aiChatToggle" title="Trợ lý AI tư vấn chọn phim">
    <i class="fa-solid fa-wand-magic-sparkles"></i>
    <span>AI Tư Vấn</span>
  </button>

  <div class="ai-chat-panel" id="aiChatPanel" aria-hidden="true">
    <div class="ai-chat-header">
      <div class="ai-chat-title">
        <span class="ai-avatar"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
        <div>
          <strong>Trợ lý AI CineX</strong>
          <small><i class="ai-online-dot"></i> Sẵn sàng tư vấn 24/7</small>
        </div>
      </div>
      <div style="display:flex; align-items:center; gap:8px;">
        <button type="button" class="ai-chat-close" id="aiChatReset" title="Cuộc trò chuyện mới" style="font-size:0.95rem;"><i class="fa-solid fa-rotate-right"></i></button>
        <button type="button" class="ai-chat-close" id="aiChatClose" aria-label="Đóng">&times;</button>
      </div>
    </div>

    <div class="ai-chat-messages" id="aiChatMessages">
      <div class="ai-msg bot">
        <div class="ai-bubble">
          Xin chào! Mình là <strong>Trợ lý AI CineX</strong>.<br>
          Mình có thể gợi ý phim đang chiếu, tra lịch chiếu, báo giá vé, combo bắp nước và tìm mã giảm giá ngay từ hệ thống rạp. Bạn cần hỗ trợ gì nào?
        </div>
      </div>
      <div class="ai-quick-replies" id="aiQuickReplies">
        <button type="button" class="ai-chip">Phim đang chiếu</button>
        <button type="button" class="ai-chip">Phim sắp chiếu</button>
        <button type="button" class="ai-chip">Lịch chiếu hôm nay</button>
        <button type="button" class="ai-chip">Mã giảm giá</button>
        <button type="button" class="ai-chip">Giá vé &amp; Ghế đôi</button>
        <button type="button" class="ai-chip">Combo bắp nước</button>
      </div>
    </div>

    <form class="ai-chat-input-bar" id="aiChatForm" autocomplete="off">
      <input type="text" id="aiChatInput" placeholder="Hỏi phim, lịch chiếu, mã giảm giá..." maxlength="250">
      <button type="submit" class="ai-send-btn" aria-label="Gửi">
        <i class="fa-solid fa-paper-plane"></i>
      </button>
    </form>
  </div>

  <script>
    (function () {
      var toggle = document.getElementById('aiChatToggle');
      var panel = document.getElementById('aiChatPanel');
      var closeBtn = document.getElementById('aiChatClose');
      var resetBtn = document.getElementById('aiChatReset');
      var form = document.getElementById('aiChatForm');
      var input = document.getElementById('aiChatInput');
      var msgs = document.getElementById('aiChatMessages');
      var apiUrl = "<?= BASE_URL ?>/ai/chat";
      var resetUrl = "<?= BASE_URL ?>/ai/reset";
      var posterFallback = "<?= BASE_URL ?>/public/images/movie-placeholder.webp";

      if (!toggle || !panel || !form || !input || !msgs) return;

      function formatBotText(str) {
        var safe = String(str || '')
          .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/`([^`]+)`/g, '<code class="ai-code">$1</code>');
        safe = safe.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        return safe.replace(/\n/g, '<br>');
      }

      function scrollBottom() {
        msgs.scrollTop = msgs.scrollHeight;
      }

      function appendUserMsg(text) {
        var row = document.createElement('div');
        row.className = 'ai-msg user';
        var b = document.createElement('div');
        b.className = 'ai-bubble';
        b.textContent = text;
        row.appendChild(b);
        msgs.appendChild(row);
        scrollBottom();
      }

      function appendBotReply(data) {
        var row = document.createElement('div');
        row.className = 'ai-msg bot';
        var b = document.createElement('div');
        b.className = 'ai-bubble';
        row.appendChild(b);
        msgs.appendChild(row);

        var rawText = String(data.reply || '');
        var words = rawText.split(/(\s+)/);
        var idx = 0;
        var built = '';

        function renderExtras() {
          if (Array.isArray(data.cards) && data.cards.length) {
            var list = document.createElement('div');
            list.className = 'ai-movie-cards';
            data.cards.forEach(function (c) {
              var a = document.createElement('a');
              a.className = 'ai-movie-card';
              a.href = c.url || '#';

              // Tạo ảnh bằng DOM (không nối chuỗi HTML) và tự thay ảnh dự phòng nếu poster lỗi
              var img = document.createElement('img');
              img.alt = c.title || '';
              img.loading = 'lazy';
              img.addEventListener('error', function () {
                if (img.src !== posterFallback) img.src = posterFallback;
              });
              img.src = c.image || posterFallback;
              a.appendChild(img);

              var info = document.createElement('div');
              info.className = 'ai-mc-info';
              var t = document.createElement('strong');
              t.textContent = c.title || '';
              var m = document.createElement('small');
              m.textContent = c.meta || '';
              var cta = document.createElement('span');
              cta.className = 'ai-mc-cta';
              cta.innerHTML = (c.status === 'coming_soon' ? 'Xem chi tiết' : 'Đặt vé ngay') + ' &rarr;';
              info.appendChild(t);
              info.appendChild(m);
              info.appendChild(cta);
              a.appendChild(info);

              list.appendChild(a);
            });
            row.appendChild(list);
          }

          if (Array.isArray(data.quickReplies) && data.quickReplies.length) {
            var qr = document.createElement('div');
            qr.className = 'ai-quick-replies';
            data.quickReplies.forEach(function (qText) {
              var btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'ai-chip';
              btn.textContent = qText;
              btn.addEventListener('click', function () { sendQuery(qText); });
              qr.appendChild(btn);
            });
            msgs.appendChild(qr);
          }
          scrollBottom();
        }

        // Hiệu ứng gõ chữ mượt như AI thật
        var timer = setInterval(function () {
          var step = 3;
          for (var k = 0; k < step && idx < words.length; k++, idx++) {
            built += words[idx];
          }
          b.innerHTML = formatBotText(built);
          scrollBottom();
          if (idx >= words.length) {
            clearInterval(timer);
            renderExtras();
          }
        }, 28);
      }

      function sendQuery(text) {
        var q = (text || '').trim();
        if (!q) return;
        appendUserMsg(q);
        input.value = '';

        var typing = document.createElement('div');
        typing.className = 'ai-msg bot';
        typing.innerHTML = '<div class="ai-bubble ai-typing"><span></span><span></span><span></span></div>';
        msgs.appendChild(typing);
        scrollBottom();

        fetch(apiUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: q })
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            typing.remove();
            appendBotReply(data);
          })
          .catch(function () {
            typing.remove();
            appendBotReply({ reply: 'Không kết nối được tới Trợ lý AI. Bạn vui lòng thử lại nhé!', quickReplies: ['Phim đang chiếu'] });
          });
      }

      toggle.addEventListener('click', function () {
        var isOpen = panel.classList.toggle('open');
        panel.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        if (isOpen) input.focus();
      });
      if (closeBtn) {
        closeBtn.addEventListener('click', function () {
          panel.classList.remove('open');
          panel.setAttribute('aria-hidden', 'true');
        });
      }
      if (resetBtn) {
        resetBtn.addEventListener('click', function () {
          fetch(resetUrl, { method: 'POST' }).catch(function () {});
          msgs.innerHTML =
            '<div class="ai-msg bot"><div class="ai-bubble">Mình đã làm mới cuộc trò chuyện rồi! Bạn muốn mình tư vấn phim, tra lịch chiếu hay tính thử tiền vé nào?</div></div>' +
            '<div class="ai-quick-replies" id="aiQuickReplies">' +
              '<button type="button" class="ai-chip">Phim đang chiếu</button>' +
              '<button type="button" class="ai-chip">Phim sắp chiếu</button>' +
              '<button type="button" class="ai-chip">Tối nay nên xem phim gì?</button>' +
              '<button type="button" class="ai-chip">Lịch chiếu hôm nay</button>' +
              '<button type="button" class="ai-chip">Đi 2 người hết bao nhiêu?</button>' +
              '<button type="button" class="ai-chip">Mã giảm giá</button>' +
            '</div>';
          msgs.querySelectorAll('.ai-chip').forEach(function (chip) {
            chip.addEventListener('click', function () { sendQuery(chip.textContent); });
          });
        });
      }
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendQuery(input.value);
      });
      document.querySelectorAll('#aiQuickReplies .ai-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
          sendQuery(chip.textContent);
        });
      });
    })();
  </script>

  <script src="<?= BASE_URL ?>/public/js/main.js?v=<?= @filemtime(ROOT_PATH . '/public/js/main.js') ?: time() ?>"></script>
  <script src="<?= BASE_URL ?>/public/js/validator.js?v=<?= @filemtime(ROOT_PATH . '/public/js/validator.js') ?: time() ?>"></script>
</body>
</html>
