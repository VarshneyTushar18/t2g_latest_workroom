<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4>Resignation notice</h4>
                        <div class="alert alert-<?php echo !empty($result['success']) ? 'success' : 'warning'; ?>">
                            <?php echo html_escape($result['message']); ?>
                        </div>
                        <a class="btn btn-default" href="<?php echo admin_url('hr_profile/resignation_procedures'); ?>">Back to resignation list</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>