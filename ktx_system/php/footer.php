</div> <!-- /.content -->
    </div> <!-- /.main-content -->
</div> <!-- /.wrapper -->

<div id="toast"><div class="toast-msg" id="toastMsg"></div></div>

<script>
function showToast(type, msg) {
    const toast = document.getElementById('toast');
    const box = document.getElementById('toastMsg');
    box.className = 'toast-msg ' + type;
    box.textContent = msg;
    toast.style.display = 'block';
    setTimeout(() => { toast.style.display = 'none'; }, 3000);
}
function openModal(id) { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
function formatMoneyJS(n) {
    return Number(n).toLocaleString('vi-VN') + ' đ';
}
</script>
</body>
</html>
