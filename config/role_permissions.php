<?php

// Giữ đúng ma trận quyền trong phiên bản MediBook nguồn.
return [
    'ADMIN' => ['admin:manage', 'schedule:manage', 'upload:create'],
    'BAC_SI' => ['doctor:workspace', 'result:write'],
    'BENH_NHAN' => ['appointment:manage_own', 'profile:manage_own', 'result:read_own'],
];
