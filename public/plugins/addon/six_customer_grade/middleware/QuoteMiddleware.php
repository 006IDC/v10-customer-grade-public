<?php
namespace addon\six_customer_grade\middleware;

use addon\six_customer_grade\service\Quote;
use think\response\Json;

final class QuoteMiddleware
{
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        if (strtoupper((string)$request->method()) !== 'POST'
            || !preg_match('~^console/v1/product/([1-9][0-9]*)/config_option$~', trim((string)$request->pathinfo(), '/'), $match)
            || app('http')->getName() !== 'home' || (int)get_client_id() <= 0
            || !($response instanceof Json) || (int)$response->getCode() !== 200) {
            return $response;
        }
        $body = $response->getData();
        if (!is_array($body) || (int)($body['status'] ?? 0) !== 200) return $response;
        $param = $request->param();
        if (!is_array($param)) return $response;
        $param['product_id'] = (int)$match[1];
        $adjusted = Quote::adjust($param, $body);
        if ($adjusted === $body) return $response;
        // Mutate the same response so its existing headers and cookies survive.
        $response->data($adjusted)->content(json_encode($adjusted, JSON_UNESCAPED_UNICODE));
        return $response;
    }
}
