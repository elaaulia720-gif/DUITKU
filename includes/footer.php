        </main>

        <!-- Footer -->
        <footer class="py-3 px-4 mt-auto border-top text-center text-muted small" style="background: var(--color-ivory-card); border-color: var(--color-silver-border) !important;">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <div>
                    <strong style="color: var(--color-burgundy-dark); font-family: var(--font-brand);">DUITKU</strong> &copy; <?= date('Y') ?> &mdash; Catatan Keuangan Pribadi Luxury Elegant
                </div>
                <div class="text-secondary">
                    <span>Edisi Eksklusif &bull; Presisi & Kemewahan Finansial</span>
                </div>
            </div>
        </footer>
    </div>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js 4.x -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<!-- Main App Script -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>

<?php if (isset($extra_scripts)): ?>
    <?= $extra_scripts ?>
<?php endif; ?>

</body>
</html>

