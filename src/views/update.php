<?php
/**
 * Update Task View
 *
 * @var yii\web\View $this
 * @var hbalkhi\scheduler\models\SchedulerTask $model
 */

use hbalkhi\scheduler\models\SchedulerTask;
use webtoolsnz\widgets\RadioButtonGroup;
use yii\bootstrap\ActiveForm;
use yii\bootstrap\Tabs;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;


$this->title = $model->__toString();
$this->params['breadcrumbs'][] = ['label' => SchedulerTask::label(2), 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->__toString();
?>
<div class="task-update">

    <h1><?= $this->title ?></h1>

    <?php $this->beginBlock('main'); ?>
    <?php $form = ActiveForm::begin([
        'id' => $model->formName(),
        'layout' => 'horizontal',
        'enableClientValidation' => false,
    ]); ?>

    <?= $form->field($model, 'name', ['inputOptions' => ['disabled' => 'disabled']]) ?>
    <?= $form->field($model, 'description', ['inputOptions' => ['disabled' => 'disabled']]) ?>
    <?= $form->field($model, 'schedule')->textInput([
        'id' => 'scheduler-schedule',
        'readonly' => true,
        'maxlength' => 45,
    ])->hint(Yii::t('app', 'Choose a schedule below or enter a custom cron expression.')) ?>
    <div class="form-group">
        <label for="schedule-frequency"><?= Yii::t('app', 'Schedule frequency') ?></label>
        <?= Html::dropDownList('scheduleFrequency', null, [
            'every-minute' => Yii::t('app', 'Every minute'),
            'every-n-minutes' => Yii::t('app', 'Every N minutes'),
            'every-n-hours' => Yii::t('app', 'Every N hours'),
            'daily' => Yii::t('app', 'Daily'),
            'weekly' => Yii::t('app', 'Weekly'),
            'monthly' => Yii::t('app', 'Monthly'),
            'custom' => Yii::t('app', 'Custom cron expression'),
        ], [
            'id' => 'schedule-frequency',
            'class' => 'form-control',
        ]) ?>
    </div>
    <div class="form-group" data-schedule-field="minutes">
        <label for="schedule-minutes"><?= Yii::t('app', 'Run every (minutes)') ?></label>
        <?= Html::input('number', 'scheduleMinutes', 5, [
            'id' => 'schedule-minutes',
            'class' => 'form-control',
            'min' => 1,
            'max' => 59,
        ]) ?>
    </div>
    <div class="form-group" data-schedule-field="hours">
        <label for="schedule-hours"><?= Yii::t('app', 'Run every (hours)') ?></label>
        <?= Html::input('number', 'scheduleHours', 2, [
            'id' => 'schedule-hours',
            'class' => 'form-control',
            'min' => 1,
            'max' => 23,
        ]) ?>
    </div>
    <div class="form-group" data-schedule-field="time">
        <label for="schedule-time"><?= Yii::t('app', 'Run at') ?></label>
        <?= Html::input('time', 'scheduleTime', '09:00', [
            'id' => 'schedule-time',
            'class' => 'form-control',
            'min' => '00:00',
            'max' => '23:59',
        ]) ?>
    </div>
    <div class="form-group" data-schedule-field="weekday">
        <label for="schedule-weekday"><?= Yii::t('app', 'Day of week') ?></label>
        <?= Html::dropDownList('scheduleWeekday', 1, [
            0 => Yii::t('app', 'Sunday'),
            1 => Yii::t('app', 'Monday'),
            2 => Yii::t('app', 'Tuesday'),
            3 => Yii::t('app', 'Wednesday'),
            4 => Yii::t('app', 'Thursday'),
            5 => Yii::t('app', 'Friday'),
            6 => Yii::t('app', 'Saturday'),
        ], [
            'id' => 'schedule-weekday',
            'class' => 'form-control',
        ]) ?>
    </div>
    <div class="form-group" data-schedule-field="monthday">
        <label for="schedule-monthday"><?= Yii::t('app', 'Day of month') ?></label>
        <?= Html::input('number', 'scheduleMonthday', 1, [
            'id' => 'schedule-monthday',
            'class' => 'form-control',
            'min' => 1,
            'max' => 31,
        ]) ?>
    </div>
    <p id="schedule-description" class="help-block" aria-live="polite"></p>
    <?= $form->field($model, 'status', ['inputOptions' => ['disabled' => 'disabled']]) ?>

    <?php if ($model->status_id == SchedulerTask::STATUS_RUNNING): ?>
        <?= $form->field($model, 'started_at', ['inputOptions' => ['disabled' => 'disabled']]) ?>
    <?php endif ?>

    <?= $form->field($model, 'last_run', ['inputOptions' => ['disabled' => 'disabled']]) ?>
    <?= $form->field($model, 'next_run', ['inputOptions' => ['disabled' => 'disabled']]) ?>

    <?= $form->field($model, 'active')->widget(RadioButtonGroup::className(), [
        'items' => [1 => 'Yes', 0 => 'No'],
        'itemOptions' => [
            'buttons' => [0 => ['activeState' => 'btn active btn-danger']]
        ]
    ]); ?>

    <?= Html::submitButton('<span class="glyphicon glyphicon-check"></span> ' . ($model->isNewRecord ? Yii::t('app', 'Create') : Yii::t('app', 'Save')), [
        'id' => 'save-' . $model->formName(),
        'class' => 'btn btn-primary'
    ]); ?>

    <?php ActiveForm::end(); ?>
    <?php $this->endBlock(); ?>



    <?php $this->beginBlock('logs'); ?>
    <div class="table-responsive">
        <?php Pjax::begin(['id' => 'logs']); ?>
        <?= GridView::widget([
            'layout' => '{summary}{pager}{items}{pager}',
            'dataProvider' => $logDataProvider,
            'pager' => [
                'class' => yii\widgets\LinkPager::className(),
                'firstPageLabel' => Yii::t('app', 'First'),
                'lastPageLabel' => Yii::t('app', 'Last'),
            ],
            'columns' => [
                [
                    'attribute' => 'started_at',
                    'format' => 'raw',
                    'value' => function ($m) {
                        return Html::a(Yii::$app->getFormatter()->asDatetime($m->started_at), ['view-log', 'id' => $m->id]);
                    }
                ],
                'ended_at:datetime',
                [
                    'label' => 'Duration',
                    'value' => function ($m) {
                        return $m->getDuration();
                    }
                ],
                [
                    'label' => 'Result',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-center'],
                    'value' => function ($m) {
                        return Html::tag('span', '', [
                            'class' => $m->error == 0 ? 'text-success glyphicon glyphicon-ok-circle' : 'text-danger glyphicon glyphicon-remove-circle'
                        ]);
                    }
                ],
            ],
        ]); ?>
        <?php Pjax::end(); ?>
    </div>
    <?php $this->endBlock(); ?>

    <?= Tabs::widget([
        'encodeLabels' => false,
        'id' => 'customer',
        'items' => [
            'overview' => [
                'label' => Yii::t('app', 'Overview'),
                'content' => $this->blocks['main'],
                'active' => true,
            ],
            'logs' => [
                'label' => 'Logs',
                'content' => $this->blocks['logs'],
            ],
        ]
    ]); ?>
</div>
<?php
$this->registerJs(<<<'JS'
(() => {
    const schedule = document.getElementById('scheduler-schedule');
    const frequency = document.getElementById('schedule-frequency');
    const description = document.getElementById('schedule-description');
    const fields = document.querySelectorAll('[data-schedule-field]');
    const values = {
        minutes: document.getElementById('schedule-minutes'),
        hours: document.getElementById('schedule-hours'),
        time: document.getElementById('schedule-time'),
        weekday: document.getElementById('schedule-weekday'),
        monthday: document.getElementById('schedule-monthday')
    };

    const setFieldVisibility = (field) => {
        fields.forEach((element) => {
            element.style.display = element.dataset.scheduleField === field ? '' : 'none';
        });
    };

    const setTime = (hour, minute) => {
        values.time.value = `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
    };

    const initialize = () => {
        let match;
        if (schedule.value === '* * * * *') {
            frequency.value = 'every-minute';
        } else if ((match = schedule.value.match(/^\*\/(\d+) \* \* \* \*$/))) {
            frequency.value = 'every-n-minutes';
            values.minutes.value = match[1];
        } else if ((match = schedule.value.match(/^0 \*\/(\d+) \* \* \*$/))) {
            frequency.value = 'every-n-hours';
            values.hours.value = match[1];
        } else if ((match = schedule.value.match(/^(\d+) (\d+) \* \* \*$/))) {
            frequency.value = 'daily';
            setTime(match[2], match[1]);
        } else if ((match = schedule.value.match(/^(\d+) (\d+) \* \* ([0-7])$/))) {
            frequency.value = 'weekly';
            setTime(match[2], match[1]);
            values.weekday.value = Number(match[3]) % 7;
        } else if ((match = schedule.value.match(/^(\d+) (\d+) ([1-9]|[12]\d|3[01]) \* \*$/))) {
            frequency.value = 'monthly';
            setTime(match[2], match[1]);
            values.monthday.value = match[3];
        } else {
            frequency.value = 'custom';
        }
    };

    const updateSchedule = () => {
        const mode = frequency.value;
        values.time.required = ['daily', 'weekly', 'monthly'].includes(mode);
        let cron = schedule.value;
        let readable = 'Enter a cron expression.';

        if (mode === 'every-minute') {
            cron = '* * * * *';
            readable = 'Runs every minute.';
        } else if (mode === 'every-n-minutes') {
            const interval = Math.min(59, Math.max(1, Number(values.minutes.value) || 1));
            values.minutes.value = interval;
            cron = `*/${interval} * * * *`;
            readable = `Runs every ${interval} minute${interval === 1 ? '' : 's'}.`;
        } else if (mode === 'every-n-hours') {
            const interval = Math.min(23, Math.max(1, Number(values.hours.value) || 1));
            values.hours.value = interval;
            cron = `0 */${interval} * * *`;
            readable = `Runs every ${interval} hour${interval === 1 ? '' : 's'}.`;
        } else if (mode === 'daily' || mode === 'weekly' || mode === 'monthly') {
            const [hour, minute] = values.time.value.split(':').map(Number);
            if (!Number.isInteger(hour) || !Number.isInteger(minute)) {
                description.textContent = 'Choose a valid time.';
                return;
            }
            if (mode === 'daily') {
                cron = `${minute} ${hour} * * *`;
                readable = `Runs every day at ${values.time.value}.`;
            } else if (mode === 'weekly') {
                const day = values.weekday.value;
                cron = `${minute} ${hour} * * ${day}`;
                readable = `Runs every ${values.weekday.options[values.weekday.selectedIndex].text} at ${values.time.value}.`;
            } else {
                const day = Math.min(31, Math.max(1, Number(values.monthday.value) || 1));
                values.monthday.value = day;
                cron = `${minute} ${hour} ${day} * *`;
                readable = `Runs on day ${day} of every month at ${values.time.value}.`;
            }
        }

        if (mode !== 'custom') {
            schedule.value = cron;
        }
        schedule.readOnly = mode !== 'custom';
        setFieldVisibility({
            'every-n-minutes': 'minutes',
            'every-n-hours': 'hours',
            daily: 'time',
            weekly: 'time',
            monthly: 'time'
        }[mode] || null);
        if (mode === 'weekly') {
            document.querySelector('[data-schedule-field="weekday"]').style.display = '';
        } else if (mode === 'monthly') {
            document.querySelector('[data-schedule-field="monthday"]').style.display = '';
        }
        description.textContent = readable;
    };

    initialize();
    updateSchedule();
    frequency.addEventListener('change', updateSchedule);
    Object.values(values).forEach((input) => {
        input.addEventListener('input', updateSchedule);
        input.addEventListener('change', updateSchedule);
    });
})();
JS);
?>
