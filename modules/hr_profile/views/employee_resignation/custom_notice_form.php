<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4>Custom notice period</h4>
                        <?php echo form_open(admin_url('hr_profile/resignation_notice_decision/' . (int) $resignation_id . '/custom?token=' . urlencode($token))); ?>
                        <input type="hidden" name="token" value="<?php echo html_escape($token); ?>">
                        <div class="form-group">
                            <label for="custom_notice_days">Number of notice days</label>
                            <input type="number" min="0" max="365" class="form-control" name="custom_notice_days" id="custom_notice_days" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Apply</button>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>