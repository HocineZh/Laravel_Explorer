<x-app-layout>
    <div class="container">
        <h3>📁 Explorateur sécurisé</h3>
        <div id="explorer"></div>
    </div>

    <script>
        async function load(path = '') {
            const res = await fetch(`/explorer/browse?path=${encodeURIComponent(path)}`);
            const data = await res.json();

            let html = '';
            if (path) {
                const parent = path.split('/').slice(0, -1).join('/');
                html += `<a href="#" onclick="load('${parent}')">⬅ Retour</a><hr>`;
            }

            html += '<ul>';
            data.directories.forEach(dir => {
                const newPath = path ? `${path}/${dir}` : dir;
                html += `<li>📁 <a href="#" onclick="load('${newPath}')">${dir}</a></li>`;
            });
            data.files.forEach(file => {
                const filePath = path ? `${path}/${file}` : file;
                const ext = file.split('.').pop().toLowerCase(); // récupère l'extension

                if(ext === 'html') {
                    // HTML → ouvre via /explorer/html pour réécrire les href
                    html += `<li>📄 <a href="/explorer/html?file=${encodeURIComponent(filePath)}" target="_blank">${file}</a></li>`;
                } else {
                    // PDF / TXT / autres → ouvre via /explorer/file
                    html += `<li>📄 <a href="/explorer/file?file=${encodeURIComponent(filePath)}" target="_blank">${file}</a></li>`;
                }
            });
            html += '</ul>';

            document.getElementById('explorer').innerHTML = html;
        }
        
        load();
    </script>
</x-app-layout>
