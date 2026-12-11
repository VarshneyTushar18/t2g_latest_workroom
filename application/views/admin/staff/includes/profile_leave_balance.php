<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
if (empty($profile_leave_balance) || !is_array($profile_leave_balance)) {
    return;
}
$plb = $profile_leave_balance;
?>
<div class="staff-profile-leave-balance">
    <dt class="tw-font-medium tw-text-neutral-700 tw-mb-1">Leave balance</dt>
    <?php if (!empty($plb['show_new_joinee_message'])) { ?>
        <dd class="tw-m-0">
            <p class="text-info tw-m-0" style="font-size:13px;line-height:1.45;">
                <i class="fa fa-info-circle"></i>
                Your leaves will be credited from the 2<sup>nd</sup> month of employment.
            </p>
        </dd>
    <?php } else { ?>
        <dd class="tw-m-0">
            <div class="tw-flex tw-items-baseline tw-gap-2 tw-flex-wrap">
                <span class="tw-text-2xl tw-font-semibold tw-text-primary-600">
                    <?php echo number_format((float) ($plb['available'] ?? $plb['balance'] ?? 0), 2); ?>
                </span>
                <span class="text-muted" style="font-size:13px;">days available</span>
            </div>
            <p class="text-muted tw-mb-0 tw-mt-1" style="font-size:12px;">
                Earned leave as of <?php echo html_escape($plb['month_label'] ?? date('F Y')); ?>
                <?php if (!empty($plb['pending']) && (float) $plb['pending'] > 0) { ?>
                    <br><span class="text-warning"><?php echo number_format((float) $plb['pending'], 2); ?> day(s) pending approval</span>
                <?php } ?>
            </p>
        </dd>
    <?php } ?>
</div>