// Simple modal/lightbox for CEO image
(function () {
  const ceoImg = document.getElementById('ceo-img');
  const modal = document.getElementById('ceo-modal');
  const modalImg = document.getElementById('ceo-modal-img');
  const closeBtn = document.getElementById('ceo-modal-close');
  if (!ceoImg || !modal || !modalImg || !closeBtn) return;
  ceoImg.addEventListener('click', function () {
    modal.style.display = 'block';
    modalImg.src = ceoImg.src;
    modalImg.alt = ceoImg.alt;
  });
  closeBtn.addEventListener('click', function () {
    modal.style.display = 'none';
  });
  modal.addEventListener('click', function (e) {
    if (e.target === modal) modal.style.display = 'none';
  });
})();
