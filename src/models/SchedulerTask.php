<?php

namespace hbalkhi\scheduler\models;

use yii\db\ActiveRecord;
use yii\helpers\Inflector;

/**
 * This is the model class for table "scheduler_task".
 */
class SchedulerTask extends base\SchedulerTask {
    public const STATUS_INACTIVE = 0;
    public const STATUS_PENDING = 10;
    public const STATUS_DUE = 20;
    public const STATUS_RUNNING = 30;
    public const STATUS_OVERDUE = 40;
    public const STATUS_ERROR = 50;

    /**
     * @var array
     */
    private static array $_statuses = [
        self::STATUS_INACTIVE => 'Inactive',
        self::STATUS_PENDING => 'Pending',
        self::STATUS_DUE => 'Due',
        self::STATUS_RUNNING => 'Running',
        self::STATUS_OVERDUE => 'Overdue',
        self::STATUS_ERROR => 'Error',
    ];

    /**
     * Return TaskName
     *
     * @return string
     */
    public function __toString() {
        return Inflector::camel2words($this->name);
    }

    /**
     * @param $task
     *
     * @return array|null|SchedulerTask|ActiveRecord
     */
    public static function createTaskModel($task): SchedulerTask|array|ActiveRecord|null {
        $model = self::find()
            ->where(['name' => $task->getName()])
            ->one();

        if (!$model) {
            $model = new SchedulerTask();
            $model->name = $task->getName();
            $model->active = $task->active;
            $model->next_run = $task->getNextRunDate();
            $model->last_run = NULL;
            $model->status_id = self::STATUS_PENDING;
        }

        if (empty($model->description)) {
            $model->description = $task->description;
        }

        if (empty($model->schedule)) {
            $model->schedule = $task->schedule;
        }
        $model->save(false);

        return $model;
    }

    /**
     * @return string|null
     */
    public function getStatus(): ?string {
        return self::$_statuses[$this->status_id] ?? null;
    }

    /**
     * Return a readable description for common cron expressions.
     *
     * @return string|null
     */
    public function getScheduleDescription(): ?string {
        $parts = preg_split('/\s+/', trim($this->schedule));
        if (count($parts) !== 5) {
            return null;
        }

        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = $parts;

        if ($minute === '*' && $hour === '*' && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*') {
            return 'Every minute';
        }

        if (preg_match('/^\*\/(\d+)$/', $minute, $matches)
            && $hour === '*' && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*') {
            $interval = (int)$matches[1];
            if ($interval > 0) {
                return sprintf('Every %d %s', $interval, $interval === 1 ? 'minute' : 'minutes');
            }
        }

        if ($minute === '0' && preg_match('/^\*\/(\d+)$/', $hour, $matches)
            && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*') {
            $interval = (int)$matches[1];
            if ($interval > 0) {
                return sprintf('Every %d %s', $interval, $interval === 1 ? 'hour' : 'hours');
            }
        }

        if (ctype_digit($minute) && ctype_digit($hour) && $dayOfMonth === '*' && $month === '*' && $dayOfWeek === '*'
            && (int)$minute < 60 && (int)$hour < 24) {
            return sprintf('Every day at %02d:%02d', (int)$hour, (int)$minute);
        }

        if (ctype_digit($minute) && ctype_digit($hour) && $dayOfMonth === '*' && $month === '*'
            && ctype_digit($dayOfWeek) && (int)$minute < 60 && (int)$hour < 24) {
            $weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            $day = (int)$dayOfWeek;
            if ($day >= 0 && $day <= 7) {
                return sprintf('Every %s at %02d:%02d', $weekdays[$day % 7], (int)$hour, (int)$minute);
            }
        }

        return null;
    }


    /**
     * Update the status of the task based on various factors.
     */
    public function updateStatus(): void {
        $status = $this->status_id;
        $isDue = in_array(
                $status,
                [
                    self::STATUS_PENDING,
                    self::STATUS_DUE,
                    self::STATUS_OVERDUE,
                ]
            ) && strtotime($this->next_run) <= time();

        if ($isDue && $this->started_at === null) {
            $status = self::STATUS_DUE;
        } elseif ($this->started_at !== null) {
            $status = self::STATUS_RUNNING;
        } elseif ($this->status_id === self::STATUS_ERROR) {
            $status = $this->status_id;
        } elseif (!$isDue) {
            $status = self::STATUS_PENDING;
        }

        if (!$this->active) {
            $status = self::STATUS_INACTIVE;
        }

        $this->status_id = $status;
    }

    /**
     * @param $insert
     *
     * @return bool
     */
    public function beforeSave($insert): bool {
        $this->updateStatus();
        return parent::beforeSave($insert);
    }
}
