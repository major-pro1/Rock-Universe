/* Campus Life sync: exports/imports and server save/load
   - Uses session-auth on server when available (no user_id sent; server uses $_SESSION['user_id']).
   - Uses existing showNotification(message, type) function for toasts when available.
   - Adds an accessible import modal (focus trap) for choosing file input.
*/
(function(){
	const apiPath = '../BackEnd/api/campus_life.php';

	function notify(msg, type){
		if(typeof showNotification === 'function') return showNotification(msg, type);
		try{ alert(msg); }catch(e){}
	}

	function collectData(){
		return {
			student_id: localStorage.getItem('cl_student_id') || null,
			wallet_tx: JSON.parse(localStorage.getItem('cl_wallet_tx') || '[]'),
			counsel_appts: JSON.parse(localStorage.getItem('cl_counsel_appts') || '[]'),
			health_resources: JSON.parse(localStorage.getItem('cl_health_resources') || '[]'),
			fitness_classes: JSON.parse(localStorage.getItem('cl_fitness_classes') || '[]'),
			mental_entries: JSON.parse(localStorage.getItem('cl_mental_entries') || '[]'),
			emergency_contact: JSON.parse(localStorage.getItem('cl_emergency_contact') || 'null')
		};
	}

	async function saveToServer(){
		const payload = collectData();
		try{
			const res = await fetch(apiPath, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ action: 'save', data: payload })
			});
			const j = await res.json();
			if(j.success){ notify('Campus Life saved to server.'); }
			else { notify('Save failed: '+(j.error||j.message||'unknown'),'error'); }
		}catch(err){ notify('Network error saving: '+err.message,'error'); }
	}

	async function loadFromServer(){
		try{
			const res = await fetch(apiPath + '?action=load');
			if(res.status===200){
				const j = await res.json();
				if(j.success && j.data){
					const d = j.data;
					if(d.student_id) localStorage.setItem('cl_student_id', d.student_id);
					localStorage.setItem('cl_wallet_tx', JSON.stringify(d.wallet_tx || []));
					localStorage.setItem('cl_counsel_appts', JSON.stringify(d.counsel_appts || []));
					localStorage.setItem('cl_health_resources', JSON.stringify(d.health_resources || []));
					localStorage.setItem('cl_fitness_classes', JSON.stringify(d.fitness_classes || []));
					localStorage.setItem('cl_mental_entries', JSON.stringify(d.mental_entries || []));
					localStorage.setItem('cl_emergency_contact', JSON.stringify(d.emergency_contact || null));
					notify('Campus Life loaded from server.');
					if(typeof renderCampusLife === 'function') renderCampusLife();
				} else {
					notify('No saved Campus Life found on server.', 'warning');
				}
			} else {
				notify('Server returned status '+res.status,'error');
			}
		}catch(err){ notify('Network error loading: '+err.message,'error'); }
	}

	function exportToFile(){
		const data = collectData();
		const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url; a.download = 'campus_life_export.json'; document.body.appendChild(a); a.click(); a.remove();
		URL.revokeObjectURL(url);
		notify('Exported Campus Life data.');
	}

	function importFromObject(obj){
		if(!obj) return notify('Invalid import data', 'error');
		if(obj.student_id) localStorage.setItem('cl_student_id', obj.student_id);
		localStorage.setItem('cl_wallet_tx', JSON.stringify(obj.wallet_tx || []));
		localStorage.setItem('cl_counsel_appts', JSON.stringify(obj.counsel_appts || []));
		localStorage.setItem('cl_health_resources', JSON.stringify(obj.health_resources || []));
		localStorage.setItem('cl_fitness_classes', JSON.stringify(obj.fitness_classes || []));
		localStorage.setItem('cl_mental_entries', JSON.stringify(obj.mental_entries || []));
		localStorage.setItem('cl_emergency_contact', JSON.stringify(obj.emergency_contact || null));
		notify('Campus Life imported locally.');
		if(typeof renderCampusLife === 'function') renderCampusLife();
	}

	function openImportModal(){
		// build a simple modal with a file input and OK/cancel, trap focus
		if(document.getElementById('clImportModal')){
			document.getElementById('clImportModal').classList.remove('hidden');
			return;
		}
		const modal = document.createElement('div');
		modal.id = 'clImportModal';
		modal.className = '';
		modal.setAttribute('role','dialog');
		modal.setAttribute('aria-modal','true');
		modal.style.position='fixed'; modal.style.inset='0'; modal.style.display='flex'; modal.style.alignItems='center'; modal.style.justifyContent='center'; modal.style.zIndex='2001';
		modal.innerHTML = `
			<div style="background:rgba(3,6,10,0.96);padding:20px;border-radius:12px;border:1px solid rgba(255,255,255,0.06);width:90%;max-width:520px;box-shadow:0 12px 36px rgba(0,0,0,0.6)">
				<h3 style="margin-bottom:8px">Import Campus Life</h3>
				<p class="small-muted">Choose a JSON file exported from Campus Life. This will overwrite local Campus Life data.</p>
				<input type="file" id="clImportFile" accept="application/json" style="width:100%;margin-top:10px" />
				<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px">
					<button class="btn btn-outline" id="clImportCancel">Cancel</button>
					<button class="btn" id="clImportConfirm">Import</button>
				</div>
			</div>
		`;
		document.body.appendChild(modal);

		const fileInput = modal.querySelector('#clImportFile');
		const cancelBtn = modal.querySelector('#clImportCancel');
		const okBtn = modal.querySelector('#clImportConfirm');

		function close(){ modal.remove(); }
		cancelBtn.addEventListener('click', ()=> close());
		okBtn.addEventListener('click', ()=>{
			const f = fileInput.files && fileInput.files[0];
			if(!f) return notify('Choose a JSON file first','error');
			const r = new FileReader();
			r.onload = function(e){
				try{ const obj = JSON.parse(e.target.result); importFromObject(obj); close(); }catch(err){ notify('Invalid JSON: '+err.message,'error'); }
			};
			r.readAsText(f);
		});

		// simple focus trap
		const focusables = Array.from(modal.querySelectorAll('input,button,a,select,textarea'));
		if(focusables.length) focusables[0].focus();
		modal.addEventListener('keydown', (ev)=>{
			if(ev.key === 'Escape') { ev.preventDefault(); close(); }
			if(ev.key === 'Tab'){
				const idx = focusables.indexOf(document.activeElement);
				if(ev.shiftKey){
					if(idx === 0){ focusables[focusables.length-1].focus(); ev.preventDefault(); }
				} else {
					if(idx === focusables.length-1){ focusables[0].focus(); ev.preventDefault(); }
				}
			}
		});
	}

	// show/hide controls when Campus Life page is shown/hidden
	function showControls(){ const ctl = document.getElementById('clControls'); if(ctl) ctl.style.display = 'flex'; }
	function hideControls(){ const ctl = document.getElementById('clControls'); if(ctl) ctl.style.display = 'none'; }

	document.addEventListener('DOMContentLoaded', ()=>{
		const exportBtn = document.getElementById('clExportBtn');
		const importBtn = document.getElementById('clImportBtn');
		const saveBtn = document.getElementById('clSaveServerBtn');
		const loadBtn = document.getElementById('clLoadServerBtn');

		if(exportBtn) exportBtn.addEventListener('click', exportToFile);
		if(importBtn) importBtn.addEventListener('click', openImportModal);
		if(saveBtn) saveBtn.addEventListener('click', saveToServer);
		if(loadBtn) loadBtn.addEventListener('click', loadFromServer);

		// react to custom events from SPA
		document.addEventListener('campusLifeShown', showControls);
		document.addEventListener('campusLifeHidden', hideControls);

		// show immediately if page is already active
		const cl = document.getElementById('campusLifePage');
		if(cl && cl.classList.contains('active')) showControls();
	});

	// expose for debugging
	window.CLServerSync = { saveToServer, loadFromServer, exportToFile, importFromObject };

	console.log('Campus Life sync loaded');
})();
