import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 10,
    duration: '30s',
};

const baseUrl = __ENV.BASE_URL || 'http://app:80';

export default function () {
    const routes = ['/', '/health/live', '/health/ready'];
    const response = http.get(`${baseUrl}${routes[__ITER % routes.length]}`);

    check(response, {
        'status is successful': (r) => r.status >= 200 && r.status < 400,
    });

    sleep(0.1);
}
