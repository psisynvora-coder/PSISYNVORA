import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/pendaftaran')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_nama_lengkap'), 'Siti Katalon')
WebUI.setText(findTestObject('Object Repository/Page_Pendaftaran/input_no_whatsapp'), '081298765432')
WebUI.selectOptionByValue(findTestObject('Object Repository/Page_Pendaftaran/select_jenjang_pendidikan'), 'SMA', false)
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_belum_pernah'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_hari_sen_rab_jum'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/radio_waktu_1'))
WebUI.click(findTestObject('Object Repository/Page_Pendaftaran/btn_submit_pendaftaran'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
String uname = 'kat_' + System.currentTimeMillis().toString().takeRight(6)
WebUI.setText(findTestObject('Object Repository/Page_BuatAkun/input_username'), uname)
WebUI.setText(findTestObject('Object Repository/Page_BuatAkun/input_password'), 'Siswa@123')
WebUI.click(findTestObject('Object Repository/Page_BuatAkun/btn_toggle_password'))
WebUI.setText(findTestObject('Object Repository/Page_BuatAkun/input_password_confirmation'), 'Siswa@123')
WebUI.click(findTestObject('Object Repository/Page_BuatAkun/btn_submit_buat_akun'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.verifyMatch(WebUI.getUrl(), '.*/siswa/dashboard.*', true)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/heading_Sapaan_Siswa'))
WebUI.closeBrowser()
