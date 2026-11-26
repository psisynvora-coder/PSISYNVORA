import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/heading_Sapaan_Siswa'))
WebUI.click(findTestObject('Object Repository/Common_Navigasi/btn_profil_dropdown'))
WebUI.waitForElementVisible(findTestObject('Object Repository/Common_Navigasi/btn_keluar_dropdown'), 5)
WebUI.click(findTestObject('Object Repository/Common_Navigasi/btn_keluar_dropdown'))
WebUI.waitForElementVisible(findTestObject('Object Repository/Common_Navigasi/btn_modal_konfirmasi_lanjut'), 5)
WebUI.click(findTestObject('Object Repository/Common_Navigasi/btn_modal_konfirmasi_lanjut'))
WebUI.delay(1)
WebUI.waitForPageLoad(10)
WebUI.verifyMatch(WebUI.getUrl(), '.*/login.*', true)
WebUI.verifyTextPresent('Anda telah berhasil keluar dari sistem.', false)
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/dashboard')
WebUI.verifyMatch(WebUI.getUrl(), '.*/login.*', true)
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/dashboard')
WebUI.verifyMatch(WebUI.getUrl(), '.*/login.*', true)
WebUI.closeBrowser()
