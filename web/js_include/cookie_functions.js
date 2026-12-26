export function check_cookie(name) {
    const raw_cookies = document.cookie;
    const cookie_array = raw_cookies.split(';');

    for (let cookie of cookie_array) {
        cookie = cookie.trim();
        if (cookie.startsWith(name + '=')) {
            return true;
        }
    }
    return false;
}

export function get_cookie_value(name) {
    const raw_cookies = document.cookie;
    const cookie_array = raw_cookies.split(';');

    for (let cookie of cookie_array) {
        cookie = cookie.trim();
        if (cookie.startsWith(name + '=')) {
            return cookie.split('=')[1];
        }
    }
    return null;
}