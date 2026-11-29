  </main>
</div>
<script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
<script>
document.querySelector('[data-admin-sidebar]')?.addEventListener('click',()=>document.getElementById('admin-sidebar')?.classList.toggle('is-open'));
</script>
</body>
</html>
