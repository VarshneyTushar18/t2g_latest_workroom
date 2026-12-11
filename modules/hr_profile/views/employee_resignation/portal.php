<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="tw-font-semibold">Resignation</h4>
                        <p class="text-muted">Submit your resignation request here. HR and your reporting manager will receive an email to choose release period.</p>
                        <hr>

                        <?php if ($resignation) {
                            $pct = isset($progress) ? (float) $progress : 0;
                            if (isset($resignation->notice_type) && $resignation->notice_type === 'pending') {
                                $pct = min($pct, 15);
                            }
                            ?>
                            <h5>Your request</h5>
                            <p><strong>Submitted:</strong> <?php echo _dt($resignation->dateoff); ?></p>
                            <?php if (!empty($resignation->resignation_reason)) { ?>
                                <p><strong>Reason:</strong><br><?php echo nl2br(html_escape($resignation->resignation_reason)); ?></p>
                            <?php } ?>
                            <?php if (!empty($resignation->notice_type) && $resignation->notice_type !== 'pending') { ?>
                                <p><strong>Notice type:</strong> <?php echo html_escape(ucfirst($resignation->notice_type)); ?></p>
                                <p><strong>Last working day:</strong> <?php echo _dt($resignation->dateoff); ?></p>
                            <?php } else { ?>
                                <p class="text-warning"><strong>Waiting for manager/HR</strong> to confirm notice period.</p>
                            <?php } ?>

                            <h5 class="tw-mt-4">Exit procedure progress</h5>
                            <div class="goal-progress" data-reverse="true">
                                <strong class="goal-percent"><?php echo html_escape($pct); ?>%</strong>
                            </div>
                            <input type="hidden" id="resign-progress-val" value="<?php echo html_escape($pct / 100); ?>">
                            <script src="<?php echo base_url('assets/plugins/jquery-circle-progress/circle-progress.min.js'); ?>"></script>
                            <script>
                                $(function () {
                                    var percent = parseFloat($('#resign-progress-val').val() || 0);
                                    if ($('.goal-progress').circleProgress) {
                                        $('.goal-progress').circleProgress({ value: percent, size: 120, fill: { color: '#141e46' } });
                                    }
                                });
                            </script>
                        <?php } else { ?>
                            <?php echo form_open(admin_url('hr_profile/submit_employee_resignation')); ?>
                            <div class="form-group">
                                <label for="resignation_reason" class="control-label"><span class="text-danger">*</span> Reason for resignation</label>
                                <textarea name="resignation_reason" id="resignation_reason" class="form-control" rows="5" required placeholder="Please describe your reason"></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger" onclick="return confirm('Submit resignation request?');">Submit resignation</button>
                            <?php echo form_close(); ?>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>