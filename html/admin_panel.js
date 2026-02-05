document.addEventListener('DOMContentLoaded', () => {
    const usersTableBody = document.querySelector('#usersTable tbody');

    // Load and display users
    async function loadUsers() {
        const users = await fetchUsers();
        renderUsers(users);
    }

    async function fetchUsers() {
        try {
            const resp = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'fetch' })
            });
            const data = await resp.json();
            if (!data.success || !Array.isArray(data.users)) return [];
            return data.users;
        } catch (err) {
            console.error('Error loading users:', err);
            return [];
        }
    }

    function renderUsers(users) {
        usersTableBody.innerHTML = '';
        if (users.length === 0) {
            usersTableBody.innerHTML = '<tr><td colspan="4">No users found</td></tr>';
            return;
        }

        users.forEach(user => {
            const row = document.createElement('tr');
            row.dataset.callsign = user.callsign;
            row.innerHTML = `
                <td>${user.callsign}</td>
                <td>${user.password}</td>
                <td class="status">${user.active ? 'ACTIVE' : 'INACTIVE'}</td>
                <td>
                    <button class="toggle-button">${user.active ? 'Deactivate' : 'Activate'}</button>
                </td>
            `;
            usersTableBody.appendChild(row);
        });

        attachRowHandlers();
    }

    function attachRowHandlers() {
        document.querySelectorAll('.toggle-button').forEach(btn => {
            btn.onclick = async () => {
                const row = btn.closest('tr');
                const callsign = row.dataset.callsign;
                const action = btn.textContent.toLowerCase();

                try {
                    const formData = new FormData();
                    formData.append('callsign', callsign);
                    formData.append('action', action);

                    const resp = await fetch('toggle_user.php', {
                        method: 'POST',
                        body: formData
                    });

                    if (!resp.ok) throw new Error('Server error');

                    // Update row immediately
                    if (action === 'activate') {
                        row.querySelector('.status').textContent = 'ACTIVE';
                        btn.textContent = 'Deactivate';
                    } else {
                        row.querySelector('.status').textContent = 'INACTIVE';
                        btn.textContent = 'Activate';
                    }

                } catch (err) {
                    console.error('Error toggling user:', err);
                    alert('Failed to toggle user. Check server logs.');
                }
            };
        });
    }

    // Commit, Cancel, Refresh buttons
    document.querySelector('#commitBtn').onclick = async () => {
        try {
            const resp = await fetch('admin_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'commit' })
            });
            const data = await resp.json();
            alert(data.success ? 'Config committed and backup created.' : 'Error committing changes.');
        } catch (err) {
            console.error('Error committing config:', err);
        }
    };

    document.querySelector('#cancelBtn').onclick = loadUsers;
    document.querySelector('#refreshBtn').onclick = loadUsers;

    // Initial load
    loadUsers();
});
    document.querySelector('#restartBtn').onclick = async () => {
        if(!confirm("Restart SvxReflector now?")) return;
        try {
            const resp = await fetch('restart_svx.php', { method: 'POST' });
            const text = await resp.text();
            alert(text);
        } catch (err) {
            console.error(err);
            alert('Error restarting SvxReflector.');
        }
};

