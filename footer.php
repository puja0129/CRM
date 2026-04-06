<style>
    /* Prevent content from being hidden behind fixed footer */
    body { padding-bottom: 70px !important; }

    .site-footer {
        position: fixed;
        bottom: 0;
        right: 0;
        left: 260px;
        height: 50px;
        background: #fff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        transition: all 0.3s ease;
    }

    body.sidebar-hidden .site-footer { left: 0 !important; }
    @media (max-width: 991px) {
        .site-footer { left: 0 !important; }
    }
</style>

    </main> <footer class="site-footer">
        <p class="fs-11 text-muted fw-medium text-uppercase mb-0">
            Copyright &copy; <script>document.write(new Date().getFullYear());</script>
            <a href="https://vibetechlabs.com/" target="_blank" style="color: #4361ee; text-decoration: none; font-weight: 700;">VIBETECH LABS</a>
        </p>
    </footer>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/vendors/js/daterangepicker.min.js"></script>
    <script src="assets/vendors/js/apexcharts.min.js"></script>
    <script src="assets/vendors/js/circle-progress.min.js"></script>
    <script src="assets/js/theme-custom.js"></script>
    <script src="assets/js/common-init.min.js"></script>
    <script src="assets/js/dashboard-init.min.js"></script>
    <script src="assets/js/theme-customizer-init.min.js"></script>
    <script>
        $(function () {
            if ($.fn.tooltip) $('[data-bs-toggle="tooltip"]').tooltip();
        });
    </script>
</body>
</html>