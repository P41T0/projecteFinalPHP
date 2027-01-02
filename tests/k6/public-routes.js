import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 10,
    duration: '30s',
    insecureSkipTLSVerify: __ENV.K6_INSECURE_LOCAL_TLS === 'true',
};

const baseUrl = __ENV.BASE_URL || 'https://nginx';

export default function () {
    const routes = ['/', '/health/live', '/health/ready'];
    const response = http.get(`${baseUrl}${routes[__ITER % routes.length]}`, {
        headers: { Host: __ENV.APP_HOST_HEADER || 'localhost:8443' },
    });

    check(response, {
        'status is successful': (r) => r.status >= 200 && r.status < 400,
    });

    sleep(0.1);
}
