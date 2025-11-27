<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// small helper for toast messages
function showToast(msg, type='info'){
	const div = document.createElement('div');
	div.className = 'toast align-items-center text-bg-'+(type==='info'?'primary':type)+' border-0 position-fixed';
	div.style.right='16px'; div.style.bottom='16px'; div.style.zIndex=9999; div.role='alert';
	div.innerHTML = `<div class="d-flex"><div class="toast-body">${msg}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
	document.body.appendChild(div);
	const bs = new bootstrap.Toast(div, {delay:2500}); bs.show();
	div.addEventListener('hidden.bs.toast', ()=> div.remove());
}
</script>
		</div>
		<footer class="app-footer mt-4">
			<div class="container text-center">
				<small>&copy; <?= date('Y') ?> SI Akademik — Tema Merah/Biru/Putih</small>
			</div>
		</footer>
	</body>
	</html>