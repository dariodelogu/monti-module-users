<?php
	namespace App\Modules\Users\Middlewares;

	use Psr\Http\Message\ResponseInterface;
	use Psr\Http\Message\ServerRequestInterface;
	use Psr\Http\Server\RequestHandlerInterface;

	class IsLogged
	{
		public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
		{
			if(!\Auth::isLogged()) {
				$query = $request->getUri()->getQuery();
				\Session::set("login_redirect_url", router()->currentRoute()->toUrl() . ($query !== "" ? "?" . $query : ""));
				return \App\System\Http\Response::redirect(url("users.login"));
			}
			return $handler->handle($request);
		}
	}