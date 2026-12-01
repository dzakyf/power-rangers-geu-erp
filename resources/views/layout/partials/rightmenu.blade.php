  <ul class="navbar-nav right-nav ml-auto">


      <!-- <div class="row m-2">
          <i data-feather="inbox" class="icon"></i>
      </div> -->

      <li class="nav-item dropdown profile-nav-item">

          <a href="#" class="btn mr-1" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="View">
              <div class="row notif-icon-section">
                  <i data-feather="bell" class="icon"></i>
              </div>
          </a>

          <div class="dropdown-menu" id="notifMenu" style="width: 500px;"></div>

      </li>

      <!-- Profile dropdown -->
      <li class="nav-item dropdown profile-nav-item">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <div class="menu-profile">
                  <span>{{Auth::user()->username}}</span> / <span>{{Auth::user()->Department}}</span> / <span> {{Auth::user()->Location}} </span>&nbsp;&nbsp;
                  <img src="{{ asset('assets/images/profile.jpg') }}" alt="Profile Image" class="rounded-circle">
              </div>
          </a>
          <div class="dropdown-menu">
              <a class="dropdown-item" href="my-profile">
                  <i data-feather="user" class="icon"></i>
                  Profile
              </a>
              <a class="dropdown-item" href="change-password">
                  <i data-feather="key" class="icon"></i>
                  Change Password
              </a>
              <a class="dropdown-item" href="privilege-information">
                  <i data-feather="help-circle" class="icon"></i>
                  Privilege Information
              </a>
              <a class="dropdown-item" href="{{ route('logout') }}"
                  onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                  <i data-feather="log-out" class="icon"></i>
                  Logout
              </a>
          </div>
      </li>
  </ul>

  @push('rightmenu-script')
  <script>
      $(document).ready(function() {
          getNotifications()
      })

      function markAsRead(id, el) {
          $.ajax({
              headers: {
                  'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
              },
              url: "{{ url('notification-read') }}",
              type: "POST",
              data: { id: id, _token: "{{ csrf_token() }}" },
              success: function(res) {
                  if (el) {
                      $(el).css('background-color', '').addClass('text-muted');
                  }
                  if (res && typeof res.unread_count !== 'undefined' && res.unread_count <= 0) {
                      $('.notif-icon-section h6.text-danger').remove();
                      $('#legacyReadAllBtn').hide();
                  }
              }
          });
      }

      function markAllAsRead(e) {
          if (e) e.stopPropagation();
          $.ajax({
              headers: {
                  'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
              },
              url: "{{ url('notification-read-all') }}",
              type: "POST",
              data: { _token: "{{ csrf_token() }}" },
              success: function() {
                  $('.notif-icon-section h6.text-danger').remove();
                  $('#legacyReadAllBtn').hide();
                  $('#legacyClearReadBtn').show();
                  $('#notifMenu .legacy-notif-item').css('background-color', '').addClass('text-muted');
              }
          });
      }

      function clearReadNotifications(e) {
          if (e) e.stopPropagation();
          $.ajax({
              headers: {
                  'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
              },
              url: "{{ url('notification-clear-read') }}",
              type: "POST",
              data: { _token: "{{ csrf_token() }}" },
              success: function() {
                  getNotifications();
              }
          });
      }

      function getNotifications() {
          let notifs = $('#notifMenu')
          notifs.empty()

          $.ajax({
              headers: {
                  'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
              },
              url: "{{ url('notification-getall') }}?_token={{ csrf_token() }}",
              type: "GET",
              success: function(data) {
                  let items = (data && data.data) ? data.data : [];
                  let unreadCount = (data && typeof data.unread_count !== 'undefined')
                      ? data.unread_count
                      : items.filter(item => item.Status !== 'READ').length;
                  let readCount = items.filter(item => item.Status === 'READ').length;

                  notifs.append(`
                      <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                          <strong class="small">Notifications</strong>
                          <div>
                              <button type="button" id="legacyReadAllBtn" class="btn btn-sm btn-link p-0 small mr-2" style="${unreadCount > 0 ? '' : 'display:none;'}" onclick="markAllAsRead(event)">Read All</button>
                              <button type="button" id="legacyClearReadBtn" class="btn btn-sm btn-link text-danger p-0 small" style="${readCount > 0 ? '' : 'display:none;'}" onclick="clearReadNotifications(event)">Clear Read</button>
                          </div>
                      </div>
                  `);

                  if (items.length < 1) {
                      notifs.append('<div class="p-3 text-center">No notifications</div>');
                      return;
                  }

                  $('.notif-icon-section h6.text-danger').remove();
                  if (unreadCount > 0) {
                      $('.notif-icon-section').append(`<h6 class="text-danger">!</h6>`)
                  }

                  items.forEach(function(n, i) {
                      let isRead = n.Status === 'READ';
                      let bg = isRead ? '' : 'background-color:#eff6ff;';
                      notifs.append(`
                <a class="dropdown-item legacy-notif-item ${isRead ? 'text-muted' : ''}" style="white-space:normal;${bg}" href="javascript:void(0);" onclick="event.stopPropagation(); markAsRead(${n.ID}, this)">
                    <h6><strong>${n.Title || 'Notification'}</strong></h6>
                    <small>${n.Created_At ?? ""}</small>
                    <p style="display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden;">${n.Content || ''}</p>
                </a>
            `);

                      if (i < items.length - 1) notifs.append('<div class="dropdown-divider my-0"></div>');
                  });
              },
              error: function() {
                  notifs.html('<div class="p-3 text-center text-danger">Kesalahan Internal! Silakan coba lagi!</div>');
              }
          });
      }
  </script>
  @endpush
