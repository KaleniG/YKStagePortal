# =========================================
# Yii2 Queue Management for /var/www/stage
# =========================================

# -- TO START THE QUEUE --
# 1. Start the Yii queue listener in the background, detached from SSH, and log output:
sudo nohup php /var/www/stage/yii queue/listen &

# 2. Disown to remove the job from the shell’s job table
jobs      # check job number
disown %<JOB_ID>

# -- TO STOP THE QUEUE --
# 1. Find the PID of the running Yii queue worker
ps aux | grep yii

# 2. Kill the process (replace <PID> with the actual PHP worker PID)
sudo kill <PID>
sudo kill -9 <PID> # if it refuses to be killed

# -- TO CHECK ON THE CURRENTLY BEING PROCESSED JOBS --
php /var/www/stage/yii queue/info
redis-cli zrange queue.delayed 0 -1 WITHSCORES