<?php
namespace App\Http\Middleware;
use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
class AuditActivity { public function handle(Request $request, Closure $next) { $response = $next($request); if ($request->user() && in_array($request->method(), ['POST','PUT','PATCH','DELETE'], true)) AuditLog::create(['user_id'=>$request->user()->id,'action'=>$request->method().' '.$request->path(),'auditable_type'=>null,'auditable_id'=>null,'new_values'=>$request->except(['password','password_confirmation','current_password','token','mfa_secret','recovery_codes']),'ip_address'=>$request->ip(),'created_at'=>now()]); return $response; } }
