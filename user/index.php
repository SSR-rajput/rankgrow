<?php
// The user dashboard is routed through public/index.php at /user/dashboard.
// This file only exists for the documented folder structure and to
// prevent directory listing if the folder is ever web-accessible.
http_response_code(403);
echo 'Forbidden';
