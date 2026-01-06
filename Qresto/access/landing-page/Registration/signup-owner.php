<?php
// Legacy endpoint is now closed; route all traffic through the gated owner flow.
header('Location: owner_register.php');
exit();
