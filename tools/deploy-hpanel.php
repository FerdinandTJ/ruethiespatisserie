<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
fwrite(STDERR,"STOP: Install the Bash deployment entrypoint; see docs/CI-CD/DEPLOY-HPANEL.md.\n");
exit(1);
