import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/pendaftaran')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), 'Siswa Uji Penawaran')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '081255551111')
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Pendaftaran/select_jenjang_pendidikan'), 'SMA', false)
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_belum_pernah'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_hari_sen_rab_jum'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_waktu_1'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)

Helper.login('owner', 'owner01', 'Owner@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/section_Penawaran_Pertama'))
WebUI.verifyTextPresent('Siswa Uji Penawaran', false)
WebUI.selectOptionByIndex(findTestObject('Object Repository/Page_Owner_Dashboard/select_kelas_penawaran_pertama'), 1)
WebUI.click(findTestObject('Object Repository/Page_Owner_Dashboard/btn_kirim_penawaran_pertama'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.verifyElementVisible(findTestObject('Object Repository/Common_Navigasi/alert_sukses'))
WebUI.verifyTextPresent('Penawaran jadwal pertama berhasil dikirim ke siswa', false)
WebUI.closeBrowser()
