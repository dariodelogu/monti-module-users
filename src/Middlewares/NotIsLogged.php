<?php
	namespace App\Modules\Users\Middlewares;

	use Psr\Http\Message\ResponseInterface;
	use Psr\Http\Message\ServerRequestInterface;
	use Psr\Http\Server\RequestHandlerInterface;

	class NotIsLogged
	{
		public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
		{
			if(\Auth::isLogged()) {
				return \App\System\Http\Response::redirect("/");
			}
			return $handler->handle($request);
		}
	}