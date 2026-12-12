<?php
/**
 * Shared Authenticated Portal Footer
 */

declare(strict_types=1);
?>
        </main>
    </div>
</div>

<?php if (!empty($useCharts)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" defer></script>
<?php endif; ?>
<script src="<?= e(appUrl('public/js/main.js')) ?>" defer></script>
<?php if (!empty($useDashboardJs)): ?>
    <script src="<?= e(appUrl('public/js/dashboard.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($useCropsJs)): ?>
    <script src="<?= e(appUrl('public/js/crops.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($useWeatherJs)): ?>
    <script src="<?= e(appUrl('public/js/weather.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($useAdvisoriesJs)): ?>
    <script src="<?= e(appUrl('public/js/advisories.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($useNotificationsJs)): ?>
    <script src="<?= e(appUrl('public/js/notifications.js')) ?>" defer></script>
<?php endif; ?>
<?php if (!empty($useAdminJs)): ?>
    <script src="<?= e(appUrl('public/js/admin.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
