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

  // Quick booking uses available showtimes from database.
  const qbMovie=document.getElementById('qbMovie'), qbDate=document.getElementById('qbDate'), qbShowtime=document.getElementById('qbShowtime'), qbSubmitBtn=document.getElementById('qbSubmitBtn');
  if(qbMovie && qbDate && qbShowtime && qbSubmitBtn){
    const available=JSON.parse(document.getElementById('quickShowtimes')?.textContent||'[]');
    const reset=(select,placeholder)=>{select.replaceChildren(new Option(placeholder,''));};
    const sync=()=>{qbDate.disabled=!qbMovie.value;qbShowtime.disabled=!qbDate.value;qbSubmitBtn.disabled=!qbShowtime.value;};
    qbMovie.addEventListener('change',()=>{
      reset(qbDate,'2. Chọn Ngày');reset(qbShowtime,'3. Chọn Suất');
      const days=[...new Set(available.filter(s=>String(s.movie)===qbMovie.value).map(s=>s.day))];
      for(const day of days)qbDate.add(new Option(day.split('-').reverse().join('/'),day));
      sync();
    });
    qbDate.addEventListener('change',()=>{
      reset(qbShowtime,'3. Chọn Suất');
      available.filter(s=>String(s.movie)===qbMovie.value&&s.day===qbDate.value).forEach(s=>qbShowtime.add(new Option(s.time+' - '+(s.format||'2D')+' - '+s.room,s.id)));
      sync();
    });
    qbShowtime.addEventListener('change',sync);
    qbSubmitBtn.addEventListener('click',()=>{if(qbShowtime.value)window.location.href=qbSubmitBtn.dataset.detailBase+qbMovie.value+'?showtime='+encodeURIComponent(qbShowtime.value)+'#scheduleSection';});
    sync();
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
    let currentSeatMap = new Map();
    let seatReady = false;
    let seatRequest = 0;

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
      const quota = getTicketQuota();
      const selectedCoupleCount = selectedSeats.filter(code => currentSeatMap.get(code)?.kind === 'couple').length;
      if (stickyBookBtn) {
        stickyBookBtn.disabled = !(seatReady && ticketQty > 0 && selectedSeats.length === ticketQty &&
          selectedCoupleCount === quota.couple && selectedSeats.length - selectedCoupleCount === quota.single);
      }
      // A room without couple seats must never allow buying couple tickets.
      const available = {single: 0, couple: 0};
      for (const seat of currentSeatMap.values()) if (!seat.booked) available[seat.kind]++;
      bookingForm.querySelectorAll('.ticket-type-card').forEach(card => {
        const kind = card.dataset.seatKind === 'couple' ? 'couple' : 'single';
        const qty = Number(card.querySelector('.ticket-qty')?.value || 0);
        const plus = card.querySelector('.qty-btn.plus');
        const minus = card.querySelector('.qty-btn.minus');
        if (plus) plus.disabled = !seatReady || quota[kind] >= available[kind] || qty >= 10;
        if (minus) minus.disabled = qty <= 0;
        card.classList.toggle('seat-type-unavailable', seatReady && available[kind] === 0);
      });
    }

    // The server returns only the seats that exist in the chosen room.
    const seatMapGrid = document.getElementById('seatMapGrid');
    const isCoupleCode = code => currentSeatMap.get(code)?.kind === 'couple';

    function contiguous(positions) {
      const sorted = positions.filter(n => Number.isInteger(n)).sort((a,b) => a-b);
      return sorted.every((n,i) => i === 0 || n === sorted[i-1]+1);
    }

    function seatMapMessage(message) {
      if (!seatMapGrid) return;
      seatMapGrid.replaceChildren();
      seatMapGrid.style.gridTemplateColumns = 'minmax(0, 1fr)';
      const p = document.createElement('p');
      p.className = 'seat-map-message';
      p.textContent = message;
      seatMapGrid.append(p);
    }

    function renderRoomLayout(seats) {
      if (!seatMapGrid) return;
      seatMapGrid.replaceChildren();
      const byRow = new Map();
      for (const seat of seats) {
        if (!byRow.has(seat.row)) byRow.set(seat.row, []);
        byRow.get(seat.row).push(seat);
      }
      const rows = [...byRow.entries()].sort((a,b) => a[0].localeCompare(b[0], 'vi', {numeric:true}));
      const widthOf = seat => seat.kind === 'couple' ? 2 : 1;
      // Center rows; holes in numeric seat sequences show as gaps, never fake seats.
      const layouts = rows.map(([row, items]) => {
        items.sort((a,b) => (b.position ?? -1) - (a.position ?? -1) || b.code.localeCompare(a.code, 'vi', {numeric:true}));
        let units = 0, previous = null;
        const slots = items.map(seat => {
          const gap = previous!==null && seat.position!==null ? previous-seat.position-1 : 0;
          if (gap>0 && gap<=22) units+=gap;
          const col = units;
          units+=widthOf(seat);
          previous=seat.position;
          return {seat, col};
        });
        return {row, slots, units};
      });
      const maxUnits = Math.max(1,...layouts.map(row => row.units));
      const cell = Math.max(34, Math.min(88, Math.max(...seats.map(x=>x.code.length*6+10))));
      seatMapGrid.style.gridTemplateColumns = `28px repeat(${maxUnits}, ${cell}px)`;

      layouts.forEach(({row, slots, units}, index) => {
        const gridRow=index+1;
        const label = document.createElement('span');
        label.className='seat-row-label';
        label.textContent=row;
        label.style.gridRow=String(gridRow);
        label.style.gridColumn='1';
        seatMapGrid.append(label);
        const offset=Math.floor((maxUnits-units)/2);
        slots.forEach(({seat,col}) => {
          const code=seat.code, isCouple=seat.kind==='couple';
          const btn=document.createElement('button');
          btn.type='button';
          btn.className='seat-btn'+(isCouple?' couple':'')+(seat.booked?' booked':'');
          btn.dataset.seat=code;
          btn.dataset.row=row;
          btn.dataset.position=seat.position===null?'':String(seat.position);
          btn.textContent=code;
          btn.style.gridRow=String(gridRow);
          btn.style.gridColumn=`${2+offset+col} / span ${widthOf(seat)}`;
          btn.style.width='100%';
          btn.disabled=seat.booked;
          btn.setAttribute('aria-pressed','false');
          btn.title=code+(isCouple?' – Ghế đôi':' – Ghế đơn')+(seat.booked?' – Không còn trống':'');
          btn.addEventListener('click',()=>{
            if (!seatReady || btn.disabled) return;
            const quota=getTicketQuota();
            const selected=btn.classList.contains('selected');
            const sameRow=selectedSeats.filter(c=>{
              const x=currentSeatMap.get(c);
              return x?.kind==='single' && x.row===row && x.position!==null;
            });
            const positions=sameRow.map(c=>currentSeatMap.get(c).position);
            if (selected) {
              if (!isCouple && seat.position!==null && !contiguous(sameRow.filter(c=>c!==code).map(c=>currentSeatMap.get(c).position))) {
                showBookingAlert('Vui lòng bỏ chọn từ ghế ngoài cùng để giữ các ghế đơn liền nhau.');
                return;
              }
              selectedSeats=selectedSeats.filter(c=>c!==code);
              btn.classList.remove('selected');
              btn.setAttribute('aria-pressed','false');
            } else {
              const coupleCount=selectedSeats.filter(isCoupleCode).length;
              const singleCount=selectedSeats.length-coupleCount;
              if (isCouple ? coupleCount>=quota.couple : singleCount>=quota.single) {
                showBookingAlert(isCouple?'Vui lòng chọn thêm vé ĐÔI trước khi chọn ghế.':'Vui lòng chọn thêm vé ĐƠN trước khi chọn ghế.');
                return;
              }
              if (!isCouple && seat.position!==null && !contiguous([...positions,seat.position])) {
                showBookingAlert('Chỉ được chọn các ghế đơn liền nhau trên cùng hàng.');
                return;
              }
              selectedSeats.push(code);
              btn.classList.add('selected');
              btn.setAttribute('aria-pressed','true');
            }
            updateBookingSummary();
          });
          seatMapGrid.append(btn);
        });
      });
    }

    function removeExcessSeats() {
      const quota=getTicketQuota();
      for(const kind of ['single','couple']){
        const matching=selectedSeats.filter(c=>currentSeatMap.get(c)?.kind===kind);
        while(matching.length>quota[kind]){
          const removed=matching.pop();
          selectedSeats=selectedSeats.filter(c=>c!==removed);
          const btn=[...seatMapGrid.querySelectorAll('.seat-btn')].find(el=>el.dataset.seat===removed);
          if(btn){btn.classList.remove('selected');btn.setAttribute('aria-pressed','false');}
        }
      }
    }

    // Chọn suất chiếu
    document.querySelectorAll('.showtime-pill').forEach((pill) => {
      pill.addEventListener('click', async () => {
        document.querySelectorAll('.showtime-pill').forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');

        const stId = pill.dataset.showtimeId;
        const cinemaId = parseInt(pill.dataset.cinemaId || '1', 10);
        const cName = pill.dataset.cinemaName;
        const rName = pill.dataset.roomName || 'Rạp 01';
        const dText = pill.dataset.dateText;
        const tText = pill.dataset.timeText;

        if (showtimeInput) showtimeInput.value = stId;
        if (stickyMeta) stickyMeta.textContent = `${cName} • ${rName} • ${tText} (${dText})`;
        if (seatMapHeading) seatMapHeading.textContent = `CHỌN GHẾ - ${rName.toUpperCase()}`;

        const request=++seatRequest;
        selectedSeats=[];
        currentSeatMap=new Map();
        seatReady=false;
        if(holdTimerDisplay) holdTimerDisplay.textContent='5 phút';
        bookingForm.querySelectorAll('.ticket-qty').forEach(input=>{input.value='0';});
        bookingForm.style.display='block';
        bookingForm.querySelectorAll('.ticket-type-card').forEach(card=>{card.dataset.price='0';card.querySelector('.tt-price').textContent='Đang tải giá...';});
        seatMapMessage('Đang tải sơ đồ ghế của phòng chiếu...');
        updateBookingSummary();

        const apiBase=window.CINEX_BOOKING_CONFIG?.showtimeApiBase || '/booking/showtimeData/';
        try {
          const res=await fetch(apiBase+encodeURIComponent(stId),{cache:'no-store'});
          const data=await res.json();
          if(request!==seatRequest) return;
          if(!res.ok || data.error || !Array.isArray(data.seats) || !data.seats.length){
            throw new Error(data.error||'Không có dữ liệu ghế. Kiểm tra phòng chiếu hoặc bản nâng cấp backend.');
          }
          if(!data.prices || Object.values(data.prices).some(v=>!Number.isFinite(Number(v)))) throw new Error('Không tải được bảng giá vé.');
          bookingForm.querySelectorAll('.ticket-type-card').forEach(card=>{
            const price=Number(data.prices[card.dataset.ticketKey]);
            if(!Number.isFinite(price)) throw new Error('Thiếu giá vé.');
            card.dataset.price=String(price);
            card.querySelector('.tt-price').textContent=price.toLocaleString('vi-VN')+' VNĐ';
          });
          for(const seat of data.seats) {
            if(typeof seat.code!=='string' || !seat.code || currentSeatMap.has(seat.code)) continue;
            currentSeatMap.set(seat.code,{
              code:seat.code,kind:seat.kind==='couple'?'couple':'single',
              row:String(seat.row||'Khác'),
              position:Number.isInteger(seat.position)?seat.position:null,
              booked:Boolean(seat.booked)
            });
          }
          if (!currentSeatMap.size) throw new Error('Phòng chiếu chưa có ghế hợp lệ.');
          renderRoomLayout([...currentSeatMap.values()]);
          seatReady=true;
          if(seatMapHeading) seatMapHeading.textContent=`CHỌN GHẾ - ${rName.toUpperCase()} (${currentSeatMap.size} GHẾ)`;
          updateBookingSummary();
        } catch (err) {
          if(request!==seatRequest) return;
          seatReady=false;
          currentSeatMap=new Map();
          seatMapMessage(err.message||'Không tải được sơ đồ ghế. Vui lòng chọn lại suất chiếu.');
          updateBookingSummary();
        }

        document.getElementById('stepTicketTypes')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    bookingForm.addEventListener('submit', event => {
      if (!seatReady || stickyBookBtn?.disabled) {
        event.preventDefault();
        showBookingAlert('Vui lòng chọn suất chiếu, số lượng vé và đủ ghế phù hợp.');
      }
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
          if (input.classList.contains('ticket-qty')) removeExcessSeats();
          updateBookingSummary();
        }
      });

      plus.addEventListener('click', () => {
        const cur = parseInt(input.value || '0', 10);
        if (cur < 10 && !plus.disabled && (!input.classList.contains('ticket-qty') || seatReady)) {
          input.value = cur + 1;
          updateBookingSummary();
        }
      });
    });
  }

  // Checkout: QR generated locally, same server quote/amount used during confirm.
  const timer = document.getElementById('checkoutTimer');
  const config = window.CINEX_CHECKOUT_CONFIG;
  if (timer && config) {
    const form=document.getElementById('checkoutForm'), submit=document.getElementById('ckPaySubmitBtn');
    const amount=document.getElementById('quotedAmount'), applied=document.getElementById('appliedPromo');
    const promo=document.getElementById('promoCodeInput'), feedback=document.getElementById('promoFeedback');
    const money=n=>Number(n).toLocaleString('vi-VN')+' đ';
    let loading=false, expired=false, request=0, quoteError=false;
    function syncSubmit() {submit.disabled=expired||loading||quoteError||!document.querySelector('.ck-pay-radio:checked')||!window.QRCode;}
    function tick(){
      const rem=Math.max(0,Math.ceil(config.expiresAt-Date.now()/1000));
      timer.textContent=String(Math.floor(rem/60)).padStart(2,'0')+':'+String(rem%60).padStart(2,'0');
      expired=rem===0; syncSubmit();
      if(expired && feedback) feedback.textContent='Đã hết thời gian giữ ghế, vui lòng chọn lại.';
    }
    tick(); setInterval(tick,1000);
    window.renderMomoQR=()=>{
      const el=document.getElementById('momoQR');
      document.getElementById('momoAmount').textContent=money(amount.value);
      if(window.QRCode){el.replaceChildren(); new QRCode(el,{text:'CINEX|SIMULATED_MOMO|ORDER='+config.orderCode+'|AMOUNT='+amount.value+'|CURRENCY=VND',width:180,height:180,correctLevel:QRCode.CorrectLevel.M});}
      else el.textContent='Không tải được QR, vui lòng thử lại.';
      syncSubmit();
    };
    async function refreshQuote(code) {
      const seq=++request; loading=true; syncSubmit();
      try{
        const response=await fetch(config.applyPromoUrl+'?code='+encodeURIComponent(code),{cache:'no-store'});
        const data=await response.json(); if(seq!==request)return;
        if(!data.valid){
          if(feedback){feedback.textContent=data.message;feedback.style.color='#fca5a5';}
          // Keep last confirmed quote and restore code visibly, no wrong totals.
          quoteError=true;return;
        }
        quoteError=false; amount.value=String(data.total); applied.value=data.code;
        document.getElementById('csGrandTotal').textContent=money(data.total);
        document.getElementById('csDiscount').textContent='-'+money(data.discount);
        document.getElementById('csDiscount').parentElement.style.display=data.discount?'flex':'none';
        if(feedback){feedback.textContent=data.code?'Đã áp dụng '+data.code:'Đã bỏ mã khuyến mãi.';feedback.style.color='#4ade80';}
        window.renderMomoQR();
      }catch(e){if(seq===request){quoteError=true;if(feedback)feedback.textContent='Không thể kiểm tra mã. Vui lòng thử lại.';}}
      finally{if(seq===request){loading=false;syncSubmit();}}
    }
    document.getElementById('applyPromoBtn')?.addEventListener('click',()=>refreshQuote(promo.value.trim()));
    promo?.addEventListener('input',()=>{quoteError=promo.value.trim().toUpperCase()!==applied.value;syncSubmit();});
    form.addEventListener('submit',e=>{
      if(expired||loading||quoteError||submit.disabled||!document.querySelector('.ck-pay-radio:checked')){e.preventDefault();return;}
      document.getElementById('paymentConfirmed').value='1';
      submit.disabled=true; submit.textContent='ĐANG XÁC NHẬN...';
    });
  }

  document.querySelectorAll('.auth-banner').forEach(banner=>{
    const slides=Array.from(banner.querySelectorAll('.auth-banner-slide'));
    const dots=Array.from(banner.querySelectorAll('[data-auth-slide]'));
    if(!slides.length)return; let idx=0;
    const show=i=>{idx=(i+slides.length)%slides.length; slides.forEach((el,j)=>el.classList.toggle('active',j===idx));dots.forEach((el,j)=>el.classList.toggle('active',j===idx));};
    dots.forEach((el,i)=>el.addEventListener('click',()=>show(i)));
    banner.querySelector('[data-prev]')?.addEventListener('click',()=>show(idx-1));
    banner.querySelector('[data-next]')?.addEventListener('click',()=>show(idx+1));
    if(slides.length>1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches)setInterval(()=>show(idx+1),5000);
  });

  const toast = document.getElementById('flashToast');
  if (toast) {
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.4s';
      setTimeout(() => toast.remove(), 400);
    }, 4500);
  }
  const quickSelected=new URLSearchParams(window.location.search).get('showtime');
  if(quickSelected && /^\d+$/.test(quickSelected)){
    const btn=document.querySelector('.showtime-pill[data-showtime-id="'+quickSelected+'"]');
    if(btn){const day=btn.closest('.schedule-date-group')?.dataset.dateGroup;Array.from(document.querySelectorAll('.date-tab-btn')).find(x=>x.dataset.date===day)?.click();btn.click();}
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
