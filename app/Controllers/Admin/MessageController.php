<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Message;

final class MessageController extends AdminController
{
    protected string $nav = 'messages';

    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->queryString('page', '1'));
        $total = Message::count();

        return $this->view('messages/index', [
            'messages' => Message::page($page),
            'page'     => $page,
            'pages'    => max(1, (int) ceil($total / Message::PER_PAGE)),
            'total'    => $total,
        ]);
    }

    public function show(Request $request): Response
    {
        $message = Message::find($this->id($request)) ?? throw new HttpException(404);
        if ($message['read_at'] === null) {
            Message::markRead((int) $message['id']);
        }

        return $this->view('messages/show', ['message' => $message]);
    }

    public function unread(Request $request): Response
    {
        Message::markUnread($this->id($request));

        return $this->redirectWith('/admin/messages', 'success', 'Message marqué comme non lu.');
    }

    public function destroy(Request $request): Response
    {
        Message::delete($this->id($request));

        return $this->redirectWith('/admin/messages', 'success', 'Message supprimé.');
    }
}
