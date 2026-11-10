async (page) => {
    await page.setContent('<form><label for="photos">Fotos</label><input id="photos" name="fotos[]" type="file" multiple><div id="preview"></div></form>');
    await page.addScriptTag({path:'C:/Users/panch/gestion_equipos/public/js/equipo-photo-picker.js'});
    await page.evaluate(() => { window.picker = window.createEquipoPhotoPicker(document.querySelector('input'), document.querySelector('#preview'), () => 10); });
    const file = (name) => ({name, mimeType:'image/png', buffer:Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a3ioAAAAASUVORK5CYII=', 'base64')});
    const selected = () => page.evaluate(() => Array.from(document.querySelector('input').files).map(file => file.name));
    await page.getByLabel('Fotos', {exact:true}).setInputFiles([file('uno.png')]);
    await page.getByLabel('Fotos', {exact:true}).setInputFiles([file('dos.png')]);
    if (JSON.stringify(await selected()) !== JSON.stringify(['uno.png','dos.png'])) throw new Error('Second selection replaced first');
    await page.getByRole('button',{name:'Quitar uno.png de la selección',exact:true}).click();
    if (JSON.stringify(await selected()) !== JSON.stringify(['dos.png'])) throw new Error('Removal did not update submitted FileList');
    const submitted = await page.evaluate(() => new FormData(document.querySelector('form')).getAll('fotos[]').map(file => file.name));
    if (JSON.stringify(submitted) !== JSON.stringify(['dos.png'])) throw new Error('Incorrect form data');
    await page.getByLabel('Fotos',{exact:true}).setInputFiles([file('tres.png')]);
    if ((await selected()).length !== 2) throw new Error('Cannot add after removal');
    await page.evaluate(() => window.picker.clear());
    if ((await selected()).length !== 0 || await page.locator('#preview img').count() !== 0) throw new Error('Reset failed');
    return {accumulation:true,removal:true,submittedFilesCorrect:true,addAfterRemoval:true,reset:true};
}
