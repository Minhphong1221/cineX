/* Local QR generation and separate print modes for CineX V6.1. */
document.addEventListener('DOMContentLoaded', () => {
  const section = document.querySelector('.ticket-print-section');
  if (!section) return;
  const individual = document.getElementById('individualTickets');
  const toggle = document.getElementById('toggleIndividual');
  const generate = (el) => {
    if (el.dataset.generated === '1') return;
    try {
      if (!window.QRCode || !el.dataset.code) throw new Error('QR unavailable');
      new QRCode(el, {text: el.dataset.code, width: 168, height: 168,
        colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M});
      el.dataset.generated = '1';
    } catch (error) {
      el.textContent = 'Không tạo được QR. Sử dụng mã vé bên dưới.';
    }
  };
  const prepareIndividuals = () => {
    if (individual) individual.querySelectorAll('.cx-individual-qr').forEach(generate);
  };
  const showIndividuals = () => {
    if (!individual || !toggle) return;
    individual.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    toggle.textContent = 'ẨN VÉ RIÊNG LẺ';
    prepareIndividuals();
  };
  const resetPrint = () => {
    delete section.dataset.printMode;
    section.querySelectorAll('.cx-print-selected').forEach(el => el.classList.remove('cx-print-selected'));
  };
  let printing = false;
  const print = async (mode, id) => {
    if (printing) return;
    printing = true;
    try {
      resetPrint();
      if (mode !== 'order') {
        showIndividuals();
        if (mode === 'single') {
          const card = document.getElementById(id);
          if (!card || !individual.contains(card)) return;
          card.classList.add('cx-print-selected');
        }
      }
      section.dataset.printMode = mode;
      const images = [...section.querySelectorAll('img')];
      await Promise.allSettled(images.map(img => typeof img.decode === 'function' ? img.decode() : Promise.resolve()));
      if (document.fonts?.ready) await document.fonts.ready;
      // Allow QR canvas/image and print-mode layout to render before opening dialog.
      await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      window.print();
    } finally {
      resetPrint();
      printing = false;
    }
  };
  const groupQR = document.getElementById('ticketQR');
  if (groupQR) generate(groupQR);
  document.getElementById('printTicket')?.addEventListener('click', () => print('order'));
  if (toggle && individual) toggle.addEventListener('click', () => {
    if (individual.hidden) {
      showIndividuals();
      individual.scrollIntoView({behavior:'smooth', block:'start'});
    } else {
      individual.hidden = true;
      toggle.setAttribute('aria-expanded','false');
      toggle.textContent = 'XEM VÉ RIÊNG LẺ (' + individual.querySelectorAll('.cx-individual-card').length + ')';
    }
  });
  document.getElementById('printAllIndividual')?.addEventListener('click', () => print('all'));
  section.querySelectorAll('[data-print-ticket]').forEach(btn => {
    btn.addEventListener('click', () => print('single', btn.dataset.printTicket));
  });
  window.addEventListener('afterprint', resetPrint);
});
