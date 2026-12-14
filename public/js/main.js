// CineX Cinema UI Interactions

function closeWelcomePopup() {
  const popup = document.getElementById('welcomePopup');
  if (popup) popup.classList.remove('open');
}

document.addEventListener('DOMContentLoaded', () => {
  const popupClose = document.getElementById('welcomePopupClose');
  const popupBackdrop = document.getElementById('welcomePopupBackdrop');
  if (popupClose) popupClose.addEventListener('click', closeWelcomePopup);
  if (popupBackdrop) popupBackdrop.addEventListener('click', closeWelcomePopup);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeWelcomePopup();
  });
  const userBtn = document.getElementById('userMenuBtn');
  const userDropdown = document.getElementById('userDropdown');
  if (userBtn && userDropdown) {
    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userDropdown.classList.toggle('open');
    });
    document.addEventListener('click', () => userDropdown.classList.remove('open'));
  }

  const mobileToggle = document.getElementById('mobileToggle');
  const mainNav = document.getElementById('mainNav');
  if (mobileToggle && mainNav) {
    mobileToggle.addEventListener('click', () => mainNav.classList.toggle('open'));
  }

  // Giữ bảng Chọn rạp không bị tắt hụt khi di chuột từ nút sang danh sách rạp
  const cinemaBtn = document.getElementById('cinemaNavBtn');
  const cinemaDropdown = document.getElementById('cinemaDropdown');
  const cinemaWrap = cinemaBtn ? cinemaBtn.closest('.nav-dropdown-wrap') : null;
  if (cinemaWrap && cinemaDropdown) {
    let closeTimer = null;
    const openCinemaMenu = () => {
      if (closeTimer) clearTimeout(closeTimer);
      cinemaWrap.classList.add('is-open');
    };
    const scheduleCloseCinemaMenu = () => {
      closeTimer = setTimeout(() => {
        cinemaWrap.classList.remove('is-open');
      }, 220);
    };

    cinemaBtn.addEventListener('mouseenter', openCinemaMenu);
    cinemaBtn.addEventListener('mouseleave', scheduleCloseCinemaMenu);
    cinemaDropdown.addEventListener('mouseenter', openCinemaMenu);
    cinemaDropdown.addEventListener('mouseleave', scheduleCloseCinemaMenu);
    cinemaBtn.addEventListener('click', (e) => {
      if (window.innerWidth <= 768) {
        e.preventDefault();
        cinemaWrap.classList.toggle('is-open');
      }
    });
  }

  const langBtn = document.getElementById('langBtn');
  const langDropdown = document.getElementById('langDropdown');
  if (langBtn && langDropdown) {
    langBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      langDropdown.classList.toggle('open');
    });
    langDropdown.querySelectorAll('.lang-option').forEach((opt) => {
      opt.addEventListener('click', () => {
        const lang = opt.dataset.lang || 'VN';
        const codeEl = langBtn.querySelector('.lang-code');
        const flagEl = langBtn.querySelector('.lang-flag');
        if (codeEl) codeEl.textContent = lang;
        if (flagEl) {
          flagEl.textContent = lang === 'EN' ? 'EN' : '★';
          flagEl.classList.toggle('lang-flag-en', lang === 'EN');
        }
        langDropdown.querySelectorAll('.lang-option').forEach((o) => o.classList.remove('active'));
        opt.classList.add('active');
        langDropdown.classList.remove('open');
      });
    });
    document.addEventListener('click', () => langDropdown.classList.remove('open'));
  }

  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  let currentSlide = 0;

  function goToSlide(idx) {
    if (!slides.length) return;
    slides.forEach((s) => s.classList.remove('active'));
    dots.forEach((d) => d.classList.remove('active'));
    currentSlide = (idx + slides.length) % slides.length;
    slides[currentSlide].classList.add('active');
    if (dots[currentSlide]) dots[currentSlide].classList.add('active');
  }

  dots.forEach((dot, idx) => {
    dot.addEventListener('click', () => goToSlide(idx));
  });

  const prevBtn = document.getElementById('heroPrev');
  const nextBtn = document.getElementById('heroNext');
  if (prevBtn) prevBtn.addEventListener('click', () => goToSlide(currentSlide - 1));
  if (nextBtn) nextBtn.addEventListener('click', () => goToSlide(currentSlide + 1));

  // Custom dropdown menu trắng & chọn tuần tự 1 -> 2 -> 3 -> 4 cho thanh Đặt Vé Nhanh
  const qbSelects = Array.from(document.querySelectorAll('.quick-booking-bar select.qb-select'));
  const qbWrappers = [];
  const qbSubmitBtn = document.getElementById('qbSubmitBtn');

  function syncQuickBookingOrder() {
    if (!qbSelects.length) return;
    let prevFilled = true;
    qbSelects.forEach((sel, i) => {
      const wrap = qbWrappers[i];
      const trig = wrap.querySelector('.qb-custom-trigger');
      const hasVal = sel.value !== '';

      wrap.classList.toggle('is-disabled', !prevFilled);
      if (!prevFilled && hasVal) {
        sel.value = '';
        trig.textContent = sel.options[0]?.text || '';
        wrap.querySelectorAll('.qb-custom-option').forEach((o) => o.classList.remove('selected'));
      }
      wrap.classList.toggle('has-value', prevFilled && sel.value !== '');
      prevFilled = prevFilled && sel.value !== '';
    });

    if (qbSubmitBtn) {
      const allReady = qbSelects.every((s) => s.value !== '');
      qbSubmitBtn.classList.toggle('is-ready', allReady);
    }
  }

  qbSelects.forEach((select, index) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'qb-custom-select';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    select.style.display = 'none';

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'qb-custom-trigger';
    trigger.textContent = select.options[select.selectedIndex]?.text || '';
    wrapper.appendChild(trigger);

    const menu = document.createElement('div');
    menu.className = 'qb-custom-menu';
    Array.from(select.options).forEach((opt, idx) => {
      if (idx === 0 && opt.value === '') return;
      const item = document.createElement('button');
      item.type = 'button';
      item.className = 'qb-custom-option' + (opt.selected ? ' selected' : '');
      item.textContent = opt.text;
      item.addEventListener('click', (e) => {
        e.stopPropagation();
        select.value = opt.value;
        trigger.textContent = opt.text;
        menu.querySelectorAll('.qb-custom-option').forEach((o) => o.classList.remove('selected'));
        item.classList.add('selected');
        wrapper.classList.remove('open');

        // Reset các bước phía sau khi đổi bước hiện tại
        for (let j = index + 1; j < qbSelects.length; j++) {
          qbSelects[j].value = '';
          const nextTrig = qbWrappers[j].querySelector('.qb-custom-trigger');
          if (nextTrig) nextTrig.textContent = qbSelects[j].options[0]?.text || '';
          qbWrappers[j].querySelectorAll('.qb-custom-option').forEach((o) => o.classList.remove('selected'));
        }
        syncQuickBookingOrder();
      });
      menu.appendChild(item);
    });
    wrapper.appendChild(menu);

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      if (wrapper.classList.contains('is-disabled')) return;
      const wasOpen = wrapper.classList.contains('open');
      document.querySelectorAll('.qb-custom-select.open').forEach((w) => w.classList.remove('open'));
      if (!wasOpen) wrapper.classList.add('open');
    });

    qbWrappers.push(wrapper);
  });

  syncQuickBookingOrder();

  document.addEventListener('click', () => {
    document.querySelectorAll('.qb-custom-select.open').forEach((w) => w.classList.remove('open'));
  });

  const qbMovie = document.getElementById('qbMovie');
  if (qbSubmitBtn) {
    qbSubmitBtn.addEventListener('click', () => {
      if (qbMovie && qbMovie.value) {
        const base = qbSubmitBtn.dataset.detailBase || '/movie/detail/';
        window.location.href = `${base}${qbMovie.value}`;
      } else {
        const nowShowing = document.getElementById('now-showing');
        if (nowShowing) nowShowing.scrollIntoView({ behavior: 'smooth' });
      }
    });
  }

  if (slides.length > 1) {
    setInterval(() => goToSlide(currentSlide + 1), 6000);
  }

  // Movie Carousels (4 items/page + See More)
  document.querySelectorAll('.movie-carousel').forEach((carousel) => {
    const cards = Array.from(carousel.querySelectorAll('.movie-card'));
    const prevArrow = carousel.querySelector('.carousel-arrow.prev');
    const nextArrow = carousel.querySelector('.carousel-arrow.next');
    const dotsWrap = carousel.querySelector('.carousel-dots');
    const seeMoreBtn = carousel.querySelector('.btn-see-more');
    let page = 0;
    let expanded = false;

    const getPerPage = () => (window.innerWidth <= 768 ? 2 : 4);

    function renderCarousel() {
      const perPage = getPerPage();
      const totalPages = Math.max(1, Math.ceil(cards.length / perPage));
      if (page >= totalPages) page = totalPages - 1;

      cards.forEach((card, idx) => {
        if (expanded) {
          card.classList.remove('is-hidden-slide');
        } else {
          const inPage = idx >= page * perPage && idx < (page + 1) * perPage;
          card.classList.toggle('is-hidden-slide', !inPage);
        }
      });

      if (dotsWrap) {
        dotsWrap.innerHTML = '';
        if (!expanded && totalPages > 1) {
          for (let i = 0; i < totalPages; i++) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'carousel-dot' + (i === page ? ' active' : '');
            dot.ariaLabel = `Trang ${i + 1}`;
            dot.addEventListener('click', () => {
              page = i;
              renderCarousel();
            });
            dotsWrap.appendChild(dot);
          }
        }
      }

      if (prevArrow) prevArrow.style.display = expanded || totalPages <= 1 ? 'none' : '';
      if (nextArrow) nextArrow.style.display = expanded || totalPages <= 1 ? 'none' : '';
      if (seeMoreBtn) {
        seeMoreBtn.textContent = expanded ? 'THU GỌN' : 'XEM THÊM';
      }
    }

    if (prevArrow) {
      prevArrow.addEventListener('click', () => {
        const totalPages = Math.max(1, Math.ceil(cards.length / getPerPage()));
        page = (page - 1 + totalPages) % totalPages;
        renderCarousel();
      });
    }
    if (nextArrow) {
      nextArrow.addEventListener('click', () => {
        const totalPages = Math.max(1, Math.ceil(cards.length / getPerPage()));
        page = (page + 1) % totalPages;
        renderCarousel();
      });
    }
    if (seeMoreBtn) {
      seeMoreBtn.addEventListener('click', () => {
        expanded = !expanded;
        renderCarousel();
      });
    }

    window.addEventListener('resize', renderCarousel);
    renderCarousel();
  });

  // Promotion Carousel trên trang chủ (3 banner/trang)
  const promoCarousel = document.getElementById('promoCarousel');
  if (promoCarousel) {
    const promoCards = Array.from(promoCarousel.querySelectorAll('.promo-banner-card'));
    const promoPrev = document.getElementById('promoPrev');
    const promoNext = document.getElementById('promoNext');
    const promoDots = document.getElementById('promoDots');
    let promoPage = 0;

    const getPromoPerPage = () => (window.innerWidth <= 768 ? 1 : 3);

    function renderPromoCarousel() {
      const perPage = getPromoPerPage();
      const totalPages = Math.max(1, Math.ceil(promoCards.length / perPage));
      if (promoPage >= totalPages) promoPage = totalPages - 1;

      promoCards.forEach((card, idx) => {
        const inPage = idx >= promoPage * perPage && idx < (promoPage + 1) * perPage;
        card.classList.toggle('is-hidden-slide', !inPage);
      });

      if (promoDots) {
        promoDots.innerHTML = '';
        for (let i = 0; i < totalPages; i++) {
          const dot = document.createElement('button');
          dot.type = 'button';
          dot.className = 'carousel-dot' + (i === promoPage ? ' active' : '');
          dot.ariaLabel = `Trang khuyến mãi ${i + 1}`;
          dot.addEventListener('click', () => {
            promoPage = i;
            renderPromoCarousel();
          });
          promoDots.appendChild(dot);
        }
      }

      if (promoPrev) promoPrev.style.display = promoCards.length ? 'inline-flex' : 'none';
      if (promoNext) promoNext.style.display = promoCards.length ? 'inline-flex' : 'none';
    }

    if (promoPrev) {
      promoPrev.addEventListener('click', () => {
        const totalPages = Math.max(1, Math.ceil(promoCards.length / getPromoPerPage()));
        promoPage = (promoPage - 1 + totalPages) % totalPages;
        renderPromoCarousel();
      });
    }
    if (promoNext) {
      promoNext.addEventListener('click', () => {
        const totalPages = Math.max(1, Math.ceil(promoCards.length / getPromoPerPage()));
        promoPage = (promoPage + 1) % totalPages;
        renderPromoCarousel();
      });
    }

    window.addEventListener('resize', renderPromoCarousel);
    renderPromoCarousel();
  }

  // ==================== CINESTAR BOOKING FLOW ====================
  const regionWrap = document.getElementById('regionFilterWrap');
  const regionBtn = document.getElementById('regionFilterBtn');
  const regionLabel = document.getElementById('regionFilterLabel');
  if (regionWrap && regionBtn) {
    regionBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      regionWrap.classList.toggle('open');
    });
    regionWrap.querySelectorAll('.region-option').forEach((opt) => {
      opt.addEventListener('click', () => {
        const chosen = opt.dataset.region || 'Tất cả khu vực';
        if (regionLabel) regionLabel.textContent = chosen.toUpperCase();
        regionWrap.querySelectorAll('.region-option').forEach((o) => o.classList.remove('active'));
        opt.classList.add('active');
        regionWrap.classList.remove('open');

        document.querySelectorAll('.cinema-accordion').forEach((acc) => {
          const accRegion = acc.dataset.region || '';
          acc.style.display = (chosen === 'Tất cả khu vực' || accRegion === chosen) ? '' : 'none';
        });
      });
    });
    document.addEventListener('click', () => regionWrap.classList.remove('open'));
  }

  const dateTabBtns = document.querySelectorAll('.date-tab-btn');
  const dateGroups = document.querySelectorAll('.schedule-date-group');
  dateTabBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetDate = btn.dataset.date;
      dateTabBtns.forEach((b) => b.classList.remove('active'));
      dateGroups.forEach((g) => g.classList.toggle('active', g.dataset.dateGroup === targetDate));
      btn.classList.add('active');
    });
  });

  const bookingForm = document.getElementById('bookingFlowForm');
  if (bookingForm) {
    const showtimeInput = document.getElementById('bfShowtimeId');
    const seatsInput = document.getElementById('bfSelectedSeats');
    const stickyMeta = document.getElementById('stickyMeta');
    const stickySeatsLine = document.getElementById('stickySeatsLine');
    const stickyTotalDisplay = document.getElementById('stickyTotalDisplay');
    const stickyBookBtn = document.getElementById('stickyBookBtn');
    const seatMapHeading = document.getElementById('seatMapHeading');
    const holdTimerDisplay = document.getElementById('holdTimerDisplay');
    const alertModal = document.getElementById('bookingAlertModal');
    const alertText = document.getElementById('bookingAlertText');

    let selectedSeats = [];
    let holdInterval = null;
    let holdSeconds = 300;

    function showBookingAlert(msg) {
      if (alertModal && alertText) {
        alertText.textContent = msg;
        alertModal.classList.add('open');
      } else {
        alert(msg);
      }
    }

    function formatVnd(n) {
      return Number(n || 0).toLocaleString('vi-VN') + ' VNĐ';
    }

    function getTicketQuota() {
      let single = 0;
      let couple = 0;
      bookingForm.querySelectorAll('.ticket-type-card').forEach((card) => {
        const qty = parseInt(card.querySelector('.ticket-qty')?.value || '0', 10);
        if (card.dataset.seatKind === 'couple') {
          couple += qty;
        } else {
          single += qty;
        }
      });
      return { single, couple, total: single + couple };
    }

    function getTotalTicketQty() {
      return getTicketQuota().total;
    }

    function applyCinemaPricing(cinemaId, cinemaName) {
      const isHanoi = cinemaId === 6 || (cinemaName || '').toLowerCase().includes('hà nội');
      bookingForm.querySelectorAll('.ticket-type-card').forEach((card) => {
        const price = parseInt(isHanoi ? card.dataset.priceHanoi : card.dataset.priceDefault, 10) || 0;
        card.dataset.price = String(price);
        const priceEl = card.querySelector('.tt-price');
        if (priceEl) {
          priceEl.textContent = price.toLocaleString('en-US') + ' VNĐ';
        }
      });
    }

    function updateBookingSummary() {
      const ticketQty = getTotalTicketQty();
      let totalMoney = 0;

      bookingForm.querySelectorAll('.ticket-type-card').forEach((card) => {
        const price = parseFloat(card.dataset.price || '0');
        const qty = parseInt(card.querySelector('.ticket-qty')?.value || '0', 10);
        totalMoney += price * qty;
      });

      const comboNames = [];
      bookingForm.querySelectorAll('.combo-card').forEach((card) => {
        const price = parseFloat(card.dataset.price || '0');
        const qty = parseInt(card.querySelector('.food-qty')?.value || '0', 10);
        if (qty > 0) {
          totalMoney += price * qty;
          comboNames.push(`${qty}x ${card.dataset.foodName}`);
        }
      });

      if (seatsInput) seatsInput.value = selectedSeats.join(',');
      if (stickySeatsLine) {
        const seatTxt = selectedSeats.length ? `Ghế: ${selectedSeats.join(', ')}` : `Chưa chọn ghế (${selectedSeats.length}/${ticketQty})`;
        const comboTxt = comboNames.length ? ` • ${comboNames.join(', ')}` : '';
        stickySeatsLine.textContent = seatTxt + comboTxt;
      }
      if (stickyTotalDisplay) stickyTotalDisplay.textContent = formatVnd(totalMoney);
      if (stickyBookBtn) {
        stickyBookBtn.disabled = !(ticketQty > 0 && selectedSeats.length === ticketQty);
      }
    }

    function startHoldTimer() {
      if (holdInterval) clearInterval(holdInterval);
      holdSeconds = 300;
      const tick = () => {
        if (holdTimerDisplay) {
          const m = String(Math.floor(holdSeconds / 60)).padStart(2, '0');
          const s = String(holdSeconds % 60).padStart(2, '0');
          holdTimerDisplay.textContent = `${m}:${s}`;
        }
        if (holdSeconds <= 0) {
          clearInterval(holdInterval);
          showBookingAlert('Hết thời gian giữ vé 05:00. Vui lòng chọn lại suất chiếu!');
          selectedSeats = [];
          bookingForm.querySelectorAll('.seat-btn.selected').forEach((b) => b.classList.remove('selected'));
          updateBookingSummary();
        }
        holdSeconds--;
      };
      tick();
      holdInterval = setInterval(tick, 1000);
    }

    // Render sơ đồ ghế chuẩn Cinestar (15 hàng A-O, 23 cột, ghế đôi hàng O, khung vùng ghế đẹp F-J)
    const seatMapGrid = document.getElementById('seatMapGrid');
    const isCoupleCode = (code) => /^O\d+$/i.test(code) || code.includes('-');

    function renderRoomLayout(layoutType, cinemaId, bookedSet) {
      if (!seatMapGrid) return;
      seatMapGrid.innerHTML = '';

      const pad = (n) => String(n).padStart(2, '0');
      const rowNames = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'];

      const areColsContiguous = (cols) => {
        if (cols.length <= 1) return true;
        const sorted = [...cols].sort((a, b) => a - b);
        for (let i = 1; i < sorted.length; i++) {
          if (sorted[i] !== sorted[i - 1] + 1) return false;
        }
        return true;
      };

      function createSeatButton(code, gridRow, gridCol, colSpan = 1, isCouple = false) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'seat-btn' + (isCouple ? ' couple' : '');
        btn.dataset.seat = code;
        btn.dataset.row = String(gridRow);
        btn.dataset.col = String(gridCol);
        btn.textContent = code;
        btn.style.gridRow = String(gridRow);
        btn.style.gridColumn = colSpan > 1 ? `${gridCol} / span ${colSpan}` : String(gridCol);

        if (bookedSet.has(code.toUpperCase())) {
          btn.classList.add('booked');
          btn.disabled = true;
        }

        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const quota = getTicketQuota();
          if (quota.total <= 0) {
            showBookingAlert('Bạn chưa chọn số lượng vé ở Bước 2 (CHỌN LOẠI VÉ)!');
            return;
          }
          const isCoupleSeat = btn.classList.contains('couple');
          if (isCoupleSeat && quota.couple <= 0) {
            showBookingAlert('Bạn không có mua vé ĐÔI ở Bước 2! Vui lòng chọn vé ĐÔI hoặc chọn ghế ĐƠN.');
            return;
          }
          if (!isCoupleSeat && quota.single <= 0) {
            showBookingAlert('Bạn chỉ mua vé ĐÔI ở Bước 2! Vui lòng chọn ghế ĐÔI ở hàng O hoặc thêm vé ĐƠN.');
            return;
          }

          const sameRowSelectedCols = !isCoupleSeat
            ? Array.from(seatMapGrid.querySelectorAll(`.seat-btn.selected:not(.couple)[data-row="${gridRow}"]`))
                .map((el) => parseInt(el.dataset.col, 10))
            : [];

          if (btn.classList.contains('selected')) {
            if (!isCoupleSeat) {
              const remainingCols = sameRowSelectedCols.filter((c) => c !== gridCol);
              if (!areColsContiguous(remainingCols)) {
                showBookingAlert('Chỉ được chọn các ghế đơn liền nhau! Vui lòng bỏ chọn từ ghế ngoài cùng.');
                return;
              }
            }
            btn.classList.remove('selected');
            selectedSeats = selectedSeats.filter((s) => s !== code);
          } else {
            const selectedCoupleCount = selectedSeats.filter(isCoupleCode).length;
            const selectedSingleCount = selectedSeats.length - selectedCoupleCount;
            if (isCoupleSeat && selectedCoupleCount >= quota.couple) {
              showBookingAlert(`Bạn đã chọn đủ ${quota.couple} ghế ĐÔI!`);
              return;
            }
            if (!isCoupleSeat && selectedSingleCount >= quota.single) {
              showBookingAlert(`Bạn đã chọn đủ ${quota.single} ghế ĐƠN!`);
              return;
            }
            if (!isCoupleSeat && sameRowSelectedCols.length > 0 && !areColsContiguous([...sameRowSelectedCols, gridCol])) {
              showBookingAlert('Chỉ được chọn các ghế đơn liền nhau, không được chọn cách ghế!');
              return;
            }
            btn.classList.add('selected');
            selectedSeats.push(code);
          }
          updateBookingSummary();
        });

        seatMapGrid.appendChild(btn);
      }

      rowNames.forEach((rowLabel, rIdx) => {
        const gridRow = rIdx + 1;

        const labelEl = document.createElement('span');
        labelEl.className = 'seat-row-label' + (rowLabel === 'O' ? ' couple-row-label' : '');
        labelEl.textContent = rowLabel;
        labelEl.style.gridRow = String(gridRow);
        labelEl.style.gridColumn = '1';
        seatMapGrid.appendChild(labelEl);

        if (rIdx <= 5) {
          // Hàng A-F: 20 -> 01 (cột 5..24)
          for (let num = 20; num >= 1; num--) {
            createSeatButton(`${rowLabel}${pad(num)}`, gridRow, 5 + (20 - num));
          }
        } else if (rIdx <= 9) {
          // Hàng G-J: 22, 21 (cột 2,3) + lối đi (cột 4) + 20..01 (cột 5..24)
          createSeatButton(`${rowLabel}22`, gridRow, 2);
          createSeatButton(`${rowLabel}21`, gridRow, 3);
          for (let num = 20; num >= 1; num--) {
            createSeatButton(`${rowLabel}${pad(num)}`, gridRow, 5 + (20 - num));
          }
        } else if (rowLabel === 'K') {
          // Hàng K: 22..15 (cột 2..9) + lối đi (cột 10) + 14..01 (cột 11..24)
          for (let num = 22; num >= 15; num--) {
            createSeatButton(`K${pad(num)}`, gridRow, 2 + (22 - num));
          }
          for (let num = 14; num >= 1; num--) {
            createSeatButton(`K${pad(num)}`, gridRow, 11 + (14 - num));
          }
        } else if (rIdx <= 13) {
          // Hàng L-N: 14..01 (cột 11..24)
          for (let num = 14; num >= 1; num--) {
            createSeatButton(`${rowLabel}${pad(num)}`, gridRow, 11 + (14 - num));
          }
        } else if (rowLabel === 'O') {
          // Hàng O (Ghế Đôi): O07..O01 (7 ghế đôi, mỗi ghế chiếm 2 cột từ cột 10..23)
          for (let num = 7; num >= 1; num--) {
            const startCol = 10 + (7 - num) * 2;
            createSeatButton(`O${pad(num)}`, gridRow, startCol, 2, true);
          }
        }
      });

      // Khung viền đỏ vùng ghế trung tâm (F16..J08)
      const sweetFrame = document.createElement('div');
      sweetFrame.className = 'seat-sweetspot-frame';
      seatMapGrid.appendChild(sweetFrame);
    }

    // Chọn suất chiếu
    document.querySelectorAll('.showtime-pill').forEach((pill) => {
      pill.addEventListener('click', async () => {
        document.querySelectorAll('.showtime-pill').forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');

        const stId = pill.dataset.showtimeId;
        const cinemaId = parseInt(pill.dataset.cinemaId || '1', 10);
        const roomLayout = pill.dataset.roomLayout || 'cinestar-hall';
        const cName = pill.dataset.cinemaName;
        const rName = pill.dataset.roomName || 'Rạp 01';
        const dText = pill.dataset.dateText;
        const tText = pill.dataset.timeText;

        if (showtimeInput) showtimeInput.value = stId;
        if (stickyMeta) stickyMeta.textContent = `${cName} • ${rName} • ${tText} (${dText})`;
        if (seatMapHeading) seatMapHeading.textContent = `CHỌN GHẾ - ${rName.toUpperCase()}`;

        selectedSeats = [];
        bookingForm.style.display = 'block';
        applyCinemaPricing(cinemaId, cName);
        renderRoomLayout(roomLayout, cinemaId, new Set());
        startHoldTimer();
        updateBookingSummary();

        // Tải danh sách ghế đã đặt từ server
        const apiBase = window.CINEX_BOOKING_CONFIG?.showtimeApiBase || '/booking/showtimeData/';
        try {
          const res = await fetch(apiBase + stId);
          const data = await res.json();
          const booked = new Set((data.bookedSeats || []).map((s) => s.toUpperCase()));
          renderRoomLayout(roomLayout, cinemaId, booked);
        } catch (err) {
          console.error('Không tải được ghế đã đặt:', err);
        }

        document.getElementById('stepTicketTypes')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    // Bộ đếm số lượng vé & bắp nước
    bookingForm.querySelectorAll('.qty-stepper').forEach((stepper) => {
      const minus = stepper.querySelector('.qty-btn.minus');
      const plus = stepper.querySelector('.qty-btn.plus');
      const input = stepper.querySelector('.qty-input');
      if (!minus || !plus || !input) return;

      minus.addEventListener('click', () => {
        const cur = parseInt(input.value || '0', 10);
        if (cur > 0) {
          input.value = cur - 1;
          if (input.classList.contains('ticket-qty')) {
            const maxSeats = getTotalTicketQty();
            while (selectedSeats.length > maxSeats) {
              const removed = selectedSeats.pop();
              const btn = bookingForm.querySelector(`.seat-btn[data-seat="${removed}"]`);
              if (btn) btn.classList.remove('selected');
            }
          }
          updateBookingSummary();
        }
      });

      plus.addEventListener('click', () => {
        const cur = parseInt(input.value || '0', 10);
        if (cur < 10) {
          input.value = cur + 1;
          updateBookingSummary();
        }
      });
    });
  }

  // ==================== CHECKOUT TIMER & PROMO CODE ====================
  const checkoutTimer = document.getElementById('checkoutTimer');
  if (checkoutTimer) {
    let rem = parseInt(checkoutTimer.dataset.seconds || '300', 10);
    const cd = setInterval(() => {
      if (rem <= 0) {
        clearInterval(cd);
        checkoutTimer.textContent = '00:00';
        return;
      }
      rem--;
      const m = String(Math.floor(rem / 60)).padStart(2, '0');
      const s = String(rem % 60).padStart(2, '0');
      checkoutTimer.textContent = `${m}:${s}`;
    }, 1000);
  }

  const applyPromoBtn = document.getElementById('applyPromoBtn');
  if (applyPromoBtn) {
    applyPromoBtn.addEventListener('click', async () => {
      const code = (document.getElementById('promoCodeInput')?.value || '').trim();
      const feedback = document.getElementById('promoFeedback');
      const subEl = document.getElementById('csSubtotal');
      const discEl = document.getElementById('csDiscount');
      const grandEl = document.getElementById('csGrandTotal');
      if (!code || !subEl || !discEl || !grandEl) return;

      const baseUrl = window.CINEX_CHECKOUT_CONFIG?.applyPromoUrl || '/booking/applyPromo';
      try {
        const res = await fetch(`${baseUrl}?code=${encodeURIComponent(code)}`);
        const data = await res.json();
        const subtotal = parseFloat(subEl.dataset.amount || '0');

        if (data.valid) {
          const disc = Math.round(subtotal * (data.discount_percent / 100));
          const grand = Math.max(0, subtotal - disc);
          const discWrap = document.getElementById('csDiscountWrap');
          if (discWrap) discWrap.style.display = 'flex';
          discEl.textContent = '-' + disc.toLocaleString('en-US') + 'VND';
          grandEl.textContent = grand.toLocaleString('en-US') + 'VND';
          if (feedback) {
            feedback.style.color = '#4ade80';
            feedback.textContent = `Áp dụng thành công mã ${data.code} (-${data.discount_percent}%): ${data.title}`;
          }
        } else {
          if (feedback) {
            feedback.style.color = '#fca5a5';
            feedback.textContent = data.message || 'Mã giảm giá không hợp lệ.';
          }
        }
      } catch (err) {
        console.error(err);
      }
    });
  }

  const toast = document.getElementById('flashToast');
  if (toast) {
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.4s';
      setTimeout(() => toast.remove(), 400);
    }, 4500);
  }
});

function openTrailer(url) {
  const modal = document.getElementById('trailerModal');
  const frame = document.getElementById('trailerFrame');
  if (!modal || !frame) return;

  let embedUrl = url;
  const ytMatch = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/);
  if (ytMatch && ytMatch[1]) {
    embedUrl = `https://www.youtube.com/embed/${ytMatch[1]}?autoplay=1`;
  }
  frame.src = embedUrl;
  modal.classList.add('open');
}

function closeTrailer() {
  const modal = document.getElementById('trailerModal');
  const frame = document.getElementById('trailerFrame');
  if (modal) modal.classList.remove('open');
  if (frame) frame.src = '';
}

function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  const isPass = input.type === 'password';
  input.type = isPass ? 'text' : 'password';
  const icon = btn.querySelector('i');
  if (icon) {
    icon.classList.toggle('fa-eye', !isPass);
    icon.classList.toggle('fa-eye-slash', isPass);
  }
}

function fillDemoAccount(email, pass) {
  const emailEl = document.getElementById('loginEmail');
  const passEl = document.getElementById('loginPassword');
  if (emailEl && passEl) {
    emailEl.value = email;
    passEl.value = pass;
  }
}
