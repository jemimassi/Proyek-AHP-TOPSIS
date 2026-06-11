</div><!-- end content -->
</main><!-- end main -->
</div><!-- end layout -->

<script>
// Mobile menu toggle
const menuBtn = document.getElementById('menuBtn');
const sidebar = document.getElementById('sidebar');
if (window.innerWidth <= 768 && menuBtn) {
    menuBtn.style.display = 'flex';
}
window.addEventListener('resize', () => {
    if (menuBtn) menuBtn.style.display = window.innerWidth <= 768 ? 'flex' : 'none';
});

// Auto-hide alerts
const alerts = document.querySelectorAll('.alert');
alerts.forEach(a => {
    setTimeout(() => { a.style.opacity='0'; a.style.transition='opacity .5s'; setTimeout(()=>a.remove(),500); }, 4000);
});

// Confirm delete
function confirmDelete(url, name) {
    if (confirm('Hapus "' + name + '"? Tindakan ini tidak dapat dibatalkan.')) {
        window.location.href = url;
    }
}
</script>
</body>
</html>