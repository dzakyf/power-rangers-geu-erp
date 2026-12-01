@php
    use Illuminate\Support\Facades\Auth;
    $bpAuth = Auth::user();
    $adminorHome = $adminorHome ?? 'home-businesspartner';
@endphp
<div class="main-header side-header sticky nav nav-item">
    <div class="container-fluid main-container">
        <div class="main-header-left">
            <div class="app-sidebar__toggle mobile-toggle" data-bs-toggle="sidebar">
                <a class="open-toggle" href="javascript:void(0);"><i class="header-icons" data-eva="menu-outline"></i></a>
                <a class="close-toggle" href="javascript:void(0);"><i class="header-icons" data-eva="close-outline"></i></a>
            </div>
            <div class="responsive-logo">
                <a href="{{ url($adminorHome) }}" class="header-logo"><img src="{{ asset('adminor/img/brand/logo.webp') }}" class="logo-11" alt="logo"></a>
                <a href="{{ url($adminorHome) }}" class="header-logo"><img src="{{ asset('adminor/img/brand/logo-white.webp') }}" class="logo-1" alt="logo"></a>
            </div>
        </div>
        <button class="navbar-toggler nav-link icon navresponsive-toggler vertical-icon ms-auto" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent-4"
                aria-controls="navbarSupportedContent-4" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fe fe-more-vertical header-icons navbar-toggler-icon"></i>
        </button>
        <div class="mb-0 navbar navbar-expand-lg navbar-nav-right responsive-navbar navbar-dark p-0 mg-lg-s-auto">
            <div class="collapse navbar-collapse" id="navbarSupportedContent-4">
                <div class="main-header-right">
                    <div class="dropdown nav-item main-header-notification">
                        <a class="new nav-link" href="javascript:void(0);">
                            <i class="fe fe-bell"></i><span class="pulse-danger d-none" id="bpNotifPulse"></span>
                        </a>
                        <div class="dropdown-menu" id="bpNotifMenu" style="width: 360px; max-height: 420px; overflow-y: auto;">
                            <div class="menu-header-content bg-primary text-start d-flex justify-content-between align-items-center rounded-top-5 px-3 py-2">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <h6 class="menu-header-title text-white mb-0">Notifications</h6>
                                    <span class="badge bg-light text-primary d-none" id="bpNotifUnreadBadge" style="font-size: 0.7rem;">0</span>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 4px;">
                                    <button type="button" class="btn btn-sm btn-outline-light text-white py-0 px-2 d-none" id="bpReadAllBtn" style="font-size: 0.72rem;" onclick="bpMarkAllRead(event)">
                                        Read All
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-light text-white py-0 px-2 d-none" id="bpClearReadBtn" style="font-size: 0.72rem;" onclick="bpClearRead(event)">
                                        Clear Read
                                    </button>
                                </div>
                            </div>
                            <div id="bpNotifList"><div class="p-3 text-center text-muted">Loading…</div></div>
                        </div>
                    </div>

                    <div class="dropdown main-profile-menu nav nav-item nav-link">
                        <a class="profile-user d-flex" href="javascript:void(0);">
                            <img src="{{ asset('assets/images/profile.jpg') }}" alt="profile" class="rounded-circle" style="width:32px;height:32px;">
                            <span class="ms-2 d-none d-lg-inline text-white">{{ $bpAuth->username ?? '' }}</span>
                        </a>
                        <div class="dropdown-menu">
                            <div class="main-header-profile header-img bg-primary rounded-top-5 p-3">
                                <h6 class="mb-0">{{ $bpAuth->username ?? '' }}</h6>
                                <span class="text-muted text-sm">{{ $bpAuth->Department ?? '' }} / {{ $bpAuth->Location ?? '' }}</span>
                            </div>
                            <a class="dropdown-item" href="{{ url('my-profile') }}"><i class="fe fe-user me-2"></i> Profile</a>
                            <a class="dropdown-item" href="{{ url('change-password') }}"><i class="fe fe-key me-2"></i> Change Password</a>
                            <a class="dropdown-item" href="{{ route('logout') }}"
                               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="fe fe-log-out me-2"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">@csrf</form>
<div id="bpNotifToastContainer" aria-live="polite" aria-atomic="true" style="position: fixed; top: 72px; right: 20px; z-index: 1090; max-width: 360px; width: calc(100% - 40px); pointer-events: none;"></div>

@push('rightmenu-script')
<script>
    $(function () {
        function bpEscape(str) {
            return String(str || '').replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
        }

        function bpParseUrl(meta) {
            if (!meta) return null;
            try {
                var parsed = (typeof meta === 'string') ? JSON.parse(meta) : meta;
                return parsed && (parsed.url || parsed.link) ? (parsed.url || parsed.link) : null;
            } catch (e) {
                return null;
            }
        }

        function bpUpdateUnreadUi(count) {
            var c = parseInt(count || 0, 10);
            $('#bpNotifPulse').toggleClass('d-none', c <= 0);
            $('#bpReadAllBtn').toggleClass('d-none', c <= 0);
            $('#bpNotifUnreadBadge').toggleClass('d-none', c <= 0).text(c);
        }

        var bpToastedStorageKey = 'bp_toasted_notif_ids_{{ auth()->id() ?? "guest" }}';
        var bpMemoryToastedIds = [];

        function bpGetToastedIds() {
            try {
                var raw = window.localStorage.getItem(bpToastedStorageKey);
                var parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed)) {
                    bpMemoryToastedIds = parsed.map(String);
                    return bpMemoryToastedIds;
                }
            } catch (e) {}
            return bpMemoryToastedIds;
        }

        function bpAddToastedIds(newIds) {
            var ids = bpGetToastedIds().slice();
            newIds.forEach(function (id) {
                var s = String(id);
                if (ids.indexOf(s) === -1) {
                    ids.push(s);
                }
            });
            if (ids.length > 50) {
                ids = ids.slice(-50);
            }
            bpMemoryToastedIds = ids;
            try {
                window.localStorage.setItem(bpToastedStorageKey, JSON.stringify(ids));
            } catch (e) {}
        }

        function bpShowNotifToast(n) {
            var targetUrl = bpParseUrl(n.Metadata);
            var contentHtml = n.Content
                ? '<div class="small text-muted mt-1" style="word-break: break-word;">' + bpEscape(n.Content) + '</div>'
                : '';
            var $toast = $(
                '<div class="card shadow border mb-2 bp-notif-toast" role="alert" style="pointer-events: auto; cursor: pointer; border-left: 4px solid var(--primary-bg-color, #4d65d9) !important;">' +
                    '<div class="card-body py-2 px-3">' +
                        '<div class="d-flex justify-content-between align-items-start gap-2">' +
                            '<div class="flex-grow-1" style="min-width: 0;">' +
                                '<div class="fw-semibold text-dark small"><i class="fe fe-bell text-primary me-1"></i>' + bpEscape(n.Title || 'Notification') + '</div>' +
                                contentHtml +
                            '</div>' +
                            '<button type="button" class="btn btn-sm p-0 text-muted border-0 bg-transparent bp-toast-close" aria-label="Close" style="font-size: 1.1rem; line-height: 1; flex-shrink: 0;">&times;</button>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );

            var dismissed = false;
            var timer = setTimeout(function () {
                if (dismissed) return;
                dismissed = true;
                $toast.fadeOut(200, function () { $(this).remove(); });
            }, 6000);

            $toast.find('.bp-toast-close').on('click', function (e) {
                e.stopPropagation();
                if (dismissed) return;
                dismissed = true;
                clearTimeout(timer);
                $toast.fadeOut(150, function () { $(this).remove(); });
            });

            $toast.on('click', function () {
                if (dismissed) return;
                dismissed = true;
                clearTimeout(timer);
                $toast.fadeOut(150, function () { $(this).remove(); });
                bpMarkRead(n.ID, null, targetUrl);
            });

            $('#bpNotifToastContainer').append($toast);
        }

        function bpLoadNotifications() {
            var list = $('#bpNotifList');
            $.ajax({
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                url: "{{ url('notification-getall') }}",
                type: 'GET',
                success: function (data) {
                    list.empty();
                    var items = (data && data.data) ? data.data : [];
                    var unreadCount = (data && typeof data.unread_count !== 'undefined')
                        ? data.unread_count
                        : items.filter(function (i) { return i.Status !== 'READ'; }).length;
                    var readCount = items.filter(function (i) { return i.Status === 'READ'; }).length;
                    bpUpdateUnreadUi(unreadCount);
                    $('#bpClearReadBtn').toggleClass('d-none', readCount <= 0);

                    var toastedIds = bpGetToastedIds();
                    var newUnread = items.filter(function (n) {
                        return n && n.ID !== undefined && n.ID !== null &&
                            n.Status !== 'READ' &&
                            toastedIds.indexOf(String(n.ID)) === -1;
                    });
                    if (newUnread.length > 0) {
                        var toShow = newUnread.slice(0, 3);
                        bpAddToastedIds(toShow.map(function (n) { return n.ID; }));
                        toShow.forEach(function (n) {
                            bpShowNotifToast(n);
                        });
                    }

                    if (items.length < 1) {
                        list.append('<div class="p-3 text-center text-muted">No notifications</div>');
                        return;
                    }

                    items.forEach(function (n) {
                        var isRead = n.Status === 'READ';
                        var targetUrl = bpParseUrl(n.Metadata);
                        var bgStyle = isRead ? '' : 'background-color: #eff6ff;';
                        var titleClass = isRead ? 'text-muted fw-normal' : 'text-dark fw-semibold';
                        var dotHtml = isRead ? '' : '<span class="d-inline-block rounded-circle bg-primary me-1" style="width:7px;height:7px;vertical-align:middle;"></span>';
                        var contentHtml = n.Content
                            ? '<div class="small text-secondary text-truncate" style="max-width: 310px;">' + bpEscape(n.Content) + '</div>'
                            : '';

                        var $item = $('<a class="dropdown-item text-wrap border-bottom py-2 bp-notif-item" href="javascript:void(0);" style="' + bgStyle + '">' +
                            '<div class="d-flex justify-content-between align-items-start">' +
                                '<span class="' + titleClass + '" style="font-size:0.82rem;">' + dotHtml + bpEscape(n.Title || 'Notification') + '</span>' +
                            '</div>' +
                            contentHtml +
                            '<small class="text-muted" style="font-size:0.72rem;">' + bpEscape(n.Created_At || '') + '</small>' +
                            '</a>');

                        $item.on('click', function (e) {
                            if (!targetUrl) {
                                e.stopPropagation();
                            }
                            bpMarkRead(n.ID, $(this), targetUrl);
                        });
                        list.append($item);
                    });
                },
                error: function () { list.html('<div class="p-3 text-center text-danger">Failed to load</div>'); }
            });
        }

        window.bpMarkRead = function (id, $el, targetUrl) {
            $.post("{{ url('notification-read') }}", {
                _token: "{{ csrf_token() }}",
                id: id
            }).done(function (res) {
                if ($el) {
                    $el.css('background-color', '').find('.fw-semibold').removeClass('fw-semibold text-dark').addClass('fw-normal text-muted');
                    $el.find('.bg-primary.rounded-circle').remove();
                }
                if (res && typeof res.unread_count !== 'undefined') {
                    bpUpdateUnreadUi(res.unread_count);
                }
                $('#bpClearReadBtn').removeClass('d-none');
                if (targetUrl) {
                    window.location.href = targetUrl;
                }
            });
        };

        window.bpMarkAllRead = function (e) {
            if (e) e.stopPropagation();
            $.post("{{ url('notification-read-all') }}", {
                _token: "{{ csrf_token() }}"
            }).done(function () {
                bpUpdateUnreadUi(0);
                $('#bpNotifList .bp-notif-item').each(function () {
                    $(this).css('background-color', '').find('.fw-semibold').removeClass('fw-semibold text-dark').addClass('fw-normal text-muted');
                    $(this).find('.bg-primary.rounded-circle').remove();
                });
                if ($('#bpNotifList .bp-notif-item').length > 0) {
                    $('#bpClearReadBtn').removeClass('d-none');
                }
            });
        };

        window.bpClearRead = function (e) {
            if (e) e.stopPropagation();
            $.post("{{ url('notification-clear-read') }}", {
                _token: "{{ csrf_token() }}"
            }).done(function () {
                bpLoadNotifications();
            });
        };

        bpLoadNotifications();
        setInterval(function () {
            if (!document.hidden) {
                bpLoadNotifications();
            }
        }, 30000);
    });
</script>
@endpush
